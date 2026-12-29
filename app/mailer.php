<?php
declare(strict_types=1);

/*
 * Email notifications for managers.
 * Settings live in app/mail_config.php (see app/mail_config.example.php).
 * Mail is sent after the response has gone back to the browser where the
 * server allows it, and a mail failure never breaks the stock request.
 */

use PHPMailer\PHPMailer\PHPMailer;

// Copied on every notification unless mail_config.php sets its own 'cc' ([] = nobody).
const DEFAULT_NOTIFICATION_CC = ['technical@kawnatech.co.th', 'kewalee.t@kawnatech.co.th', 'team@kawnatech.co.th'];

// Attached certificates in one email; mail servers commonly refuse messages above 20-25 MB once encoded.
const MAX_ATTACHMENT_BYTES = 10 * 1024 * 1024;

function mail_settings(): ?array
{
    static $settings = false;
    if ($settings !== false) {
        return $settings;
    }
    $settings = null;
    $file = __DIR__ . '/mail_config.php';
    if (!is_file($file)) {
        return null;
    }
    $config = require $file;
    if (!is_array($config) || empty($config['enabled'])) {
        return null;
    }
    $validAddresses = static fn ($addresses): array => array_values(array_filter(
        array_map('trim', (array) $addresses),
        static fn ($address) => filter_var($address, FILTER_VALIDATE_EMAIL) !== false
    ));
    $to = $validAddresses($config['to'] ?? []);
    if ($to === [] || trim((string) ($config['host'] ?? '')) === '') {
        return null;
    }
    $config['to'] = $to;
    $config['cc'] = $validAddresses($config['cc'] ?? DEFAULT_NOTIFICATION_CC);
    $settings = $config;
    return $settings;
}

/** Queue one email to the managers; it is sent when the request finishes. */
function queue_manager_notification(string $subject, string $html, string $text, array $attachments = []): void
{
    if (mail_settings() === null) {
        return;
    }
    static $queue = null;
    if ($queue === null) {
        $queue = new ArrayObject();
        register_shutdown_function(static function () use ($queue): void {
            if (count($queue) === 0) {
                return;
            }
            // release the session lock so the user's next page does not wait for the mail
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            // hand the page back to the user before talking to the mail server
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            }
            ignore_user_abort(true);
            foreach ($queue as $mail) {
                send_manager_mail($mail[0], $mail[1], $mail[2], $mail[3]);
            }
        });
    }
    $queue->append([$subject, $html, $text, $attachments]);
}

/** @param array<string, string> $attachments file name shown in the mail => path on disk */
function send_manager_mail(string $subject, string $html, string $text, array $attachments = []): bool
{
    $config = mail_settings();
    if ($config === null) {
        return false;
    }
    require_once __DIR__ . '/lib/PHPMailer/Exception.php';
    require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = (string) $config['host'];
        $mail->Port = (int) ($config['port'] ?? 465);
        $secure = strtolower((string) ($config['secure'] ?? 'ssl'));
        $mail->SMTPSecure = $secure === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS
            : ($secure === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : '');
        $mail->SMTPAutoTLS = $secure !== '';
        $username = (string) ($config['username'] ?? '');
        $mail->SMTPAuth = $username !== '';
        $mail->Username = $username;
        $mail->Password = (string) ($config['password'] ?? '');
        $mail->Timeout = 15;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = PHPMailer::ENCODING_BASE64;

        $fromEmail = (string) ($config['from_email'] ?? $username);
        $mail->setFrom($fromEmail, (string) ($config['from_name'] ?? 'StudBolt Stock'));
        foreach ($config['to'] as $address) {
            $mail->addAddress($address);
        }
        foreach ($config['cc'] as $address) {
            $mail->addCC($address);
        }
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->AltBody = $text;
        foreach ($attachments as $name => $path) {
            if (is_file($path)) {
                $mail->addAttachment($path, $name, PHPMailer::ENCODING_BASE64, 'application/pdf');
            }
        }
        $mail->send();
        return true;
    } catch (Throwable $exception) {
        // never log the password; PHPMailer's ErrorInfo holds only the server reply
        error_log('Manager notification email failed: ' . $mail->ErrorInfo);
        return false;
    }
}

/** Build and queue the "new stock request" email. */
function notify_stock_request(array $user, array $product, array $request): void
{
    $config = mail_settings();
    if ($config === null) {
        return;
    }
    $certificates = $request['type'] === 'OUT' ? request_certificates((int) $product['id']) : null;
    [$subject, $html, $text] = build_stock_request_email(
        $user,
        $product,
        $request,
        rtrim((string) ($config['site_url'] ?? ''), '/'),
        $certificates
    );
    $attachments = [];
    foreach ($certificates ?? [] as $certificate) {
        if ($certificate['attached']) {
            $attachments[$certificate['attachment_name']] = $certificate['path'];
        }
    }
    queue_manager_notification($subject, $html, $text, $attachments);
}

/**
 * Stud + nut certificates of the requested item, each marked with whether it fits in the mail.
 * Null when they could not be looked up: the request email must go out either way.
 */
function request_certificates(int $productId): ?array
{
    if (!function_exists('certificatesForProduct')) {
        return null;
    }
    try {
        $statement = db()->prepare(
            'SELECT size_mm, diameter_mm, length_mm, grade, description, short_description, coating FROM products WHERE id = ? LIMIT 1'
        );
        $statement->execute([$productId]);
        $details = $statement->fetch();
        $certificates = $details ? certificatesForProduct(db(), $details) : [];
        $total = 0;
        foreach ($certificates as &$certificate) {
            $certificate['path'] = certificateDir() . '/' . basename((string) $certificate['file_name']);
            $size = is_file($certificate['path']) ? (int) filesize($certificate['path']) : 0;
            $certificate['attached'] = $size > 0 && $total + $size <= MAX_ATTACHMENT_BYTES;
            $total += $certificate['attached'] ? $size : 0;
            $certificate['attachment_name'] = 'Cert_'
                . trim(preg_replace('/[^A-Za-z0-9.-]+/', '_', $certificate['po_no']) ?? '', '_')
                . '_' . $certificate['stud_cert_no'] . '_stud+nut.pdf';
        }
        unset($certificate);
        return $certificates;
    } catch (Throwable $exception) {
        error_log('Certificates for the request email could not be read: ' . $exception->getMessage());
        return null;
    }
}

/**
 * Subject, HTML and plain text of the "new stock request" email.
 *
 * Classic Outlook renders mail with Word: it ignores padding, background and
 * max-width on div/a/span, and shows Thai in a tiny fallback font unless the
 * mso-*-font settings name one. So the layout is tables with inline styles,
 * and every text cell carries $font.
 *
 * @return array{0: string, 1: string, 2: string}
 */
function build_stock_request_email(array $user, array $product, array $request, string $siteUrl, ?array $certificates = null): array
{
    $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $types = [
        'OUT' => ['label' => 'เบิกออก', 'color' => '#c53b42', 'tint' => '#fdf0f1'],
        'IN' => ['label' => 'รับเข้า', 'color' => '#07845d', 'tint' => '#ebf7f3'],
        'ADJUST' => ['label' => 'ปรับยอด', 'color' => '#b45309', 'tint' => '#fdf4e7'],
    ];
    $roleLabels = ['stock_staff' => 'พนักงานคลัง', 'employee' => 'พนักงานเบิกสินค้า', 'manager' => 'ผู้จัดการ'];

    $type = (string) $request['type'];
    ['label' => $typeLabel, 'color' => $color, 'tint' => $tint] = $types[$type]
        ?? ['label' => $type, 'color' => '#1769e0', 'tint' => '#eef4fd'];
    $qty = (int) $request['qty'];
    $current = (int) $product['qty'];
    // ADJUST carries the counted quantity, the other types carry the change
    $after = match ($type) {
        'OUT' => $current - $qty,
        'IN' => $current + $qty,
        default => $qty,
    };
    $change = $after - $current;
    $changeText = ($change > 0 ? '+' : ($change < 0 ? '−' : '')) . number_format(abs($change));
    $qtyText = ($type === 'ADJUST' ? 'นับได้จริง ' : '') . number_format($qty) . ' ชิ้น';

    $username = (string) ($user['username'] ?? '');
    $requester = trim((string) ($user['full_name'] ?? '')) ?: $username;
    $role = $roleLabels[$user['role'] ?? ''] ?? (string) ($user['role'] ?? '');
    $productName = trim(implode(' ', array_filter([
        (string) ($product['size_mm'] ?? ''),
        (string) ($product['grade'] ?? ''),
    ])));
    $requestId = '#' . (int) $request['id'];
    $skuNo = function_exists('awardedNoBySku') ? (awardedNoBySku()[strtolower((string) $product['sku'])] ?? '') : '';
    $skuLabel = ($skuNo !== '' ? 'No. ' . $skuNo . ' · ' : '') . $product['sku'];
    $approveUrl = $siteUrl !== '' ? $siteUrl . '/index.php?page=accounts#stock-requests' : '';

    $subject = '[StudBolt Stock] คำขอ' . $typeLabel . ' ' . $qtyText . ' · ' . $skuLabel . ' รออนุมัติ';

    $details = [
        'ผู้ขอ' => $requester . ' (' . $username . ') · ' . $role,
        'เลขที่ใบงาน' => $request['job_ref'] !== '' ? $request['job_ref'] : '-',
        'PO' => ($request['po_no'] ?? '') !== '' ? $request['po_no'] : null,
        'หมายเหตุ' => $request['note'] !== '' ? $request['note'] : '-',
        'เวลาที่ขอ' => date('d/m/Y H:i') . ' น.',
    ];
    $details = array_filter($details, static fn ($value): bool => $value !== null);

    $font = static fn (int $px, string $textColor, bool $bold = false): string =>
        "font-family:Prompt,Tahoma,'Leelawadee UI',Arial,sans-serif;mso-ascii-font-family:Tahoma;mso-hansi-font-family:Tahoma;mso-bidi-font-family:Tahoma;"
        . "font-size:{$px}px;mso-bidi-font-size:{$px}px;line-height:" . (int) round($px * 1.5) . 'px;mso-line-height-rule:exactly;'
        . 'font-weight:' . ($bold ? 'bold;mso-bidi-font-weight:bold' : 'normal') . ";color:{$textColor};";
    $table = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;mso-table-lspace:0;mso-table-rspace:0">';

    $detailRows = '';
    foreach ($details as $label => $value) {
        $detailRows .= '<tr>'
            . '<td width="96" valign="top" style="width:96px;padding:10px 12px 10px 0;border-bottom:1px solid #e6ecf3;' . $font(14, '#5b6b80') . '">' . $e($label) . '</td>'
            . '<td valign="top" style="padding:10px 0;border-bottom:1px solid #e6ecf3;word-break:break-word;' . $font(14, '#0f172a') . '">' . nl2br($e($value)) . '</td>'
            . '</tr>';
    }

    $figures = [number_format($current), $changeText, number_format($after)];
    // three figures share one row, so long numbers get a smaller size to fit a phone
    $figureSize = max(array_map('mb_strlen', $figures)) > 5 ? 19 : 26;
    $figure = static fn (string $label, string $value, string $valueColor): string =>
        '<td width="33%" align="center" valign="top" bgcolor="' . $tint . '" style="width:33%;padding:16px 4px;background-color:' . $tint . '">'
        . '<p style="margin:0;' . $font(13, '#5b6b80') . '">' . $e($label) . '</p>'
        . '<p style="margin:4px 0 0;' . $font($figureSize, $valueColor, true) . '">' . $e($value) . '</p>'
        . '</td>';

    $button = $approveUrl === '' ? '' :
        '<tr><td align="center" style="padding:28px 28px 4px">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="border-collapse:separate"><tr>'
        . '<td align="center" bgcolor="#1769e0" style="background-color:#1769e0;border-radius:8px;padding:14px 36px">'
        . '<a href="' . $e($approveUrl) . '" target="_blank" style="text-decoration:none;' . $font(16, '#ffffff', true) . '">'
        . '<span style="color:#ffffff;text-decoration:none">เปิดหน้าอนุมัติคำขอ</span></a>'
        . '</td></tr></table></td></tr>';

    $certificateLines = [];
    foreach ($certificates ?? [] as $certificate) {
        $certificateLines[] = [
            'title' => 'PO ' . $certificate['po_no'] . ' · Item ' . $certificate['item_no'],
            'facts' => [
                'Stud ' . $certificate['stud_grade'] . ' · ' . $certificate['stud_cert_no'] . ' · Heat ' . ($certificate['stud_heat'] ?: '-'),
                'Nut ' . $certificate['nut_grade'] . ' · ' . $certificate['nut_cert_no'] . ' · Heat ' . ($certificate['nut_heat'] ?: '-'),
            ],
            'notes' => $certificate['notes'],
            'url' => $siteUrl !== '' ? $siteUrl . '/index.php?cert=' . (int) $certificate['id'] : '',
            'file' => $certificate['attached']
                ? 'ไฟล์แนบ: ' . $certificate['attachment_name']
                : 'ไม่ได้แนบไฟล์ เปิดดูได้จากหน้าเบิกสินค้าบนเว็บ',
        ];
    }
    $certificateIntro = $certificates === [] ? 'ยังไม่มีใบเซอร์ของสินค้านี้ในระบบ'
        : (count($certificateLines) > 1 ? 'สินค้านี้มีใบเซอร์หลาย PO ใช้เฉพาะ PO ของของที่เบิกจริง' : '');
    $certificateHtml = '';
    if ($certificates !== null) {
        $certificateHtml = '<tr><td style="padding:24px 28px 0">'
            . '<p style="margin:0;' . $font(16, '#0f172a', true) . '">ใบเซอร์ stud และ nut</p>'
            . ($certificateIntro !== '' ? '<p style="margin:2px 0 0;' . $font(13, '#5b6b80') . '">' . $e($certificateIntro) . '</p>' : '')
            . $table;
        foreach ($certificateLines as $line) {
            $certificateHtml .= '<tr><td style="padding:10px 0;border-bottom:1px solid #e6ecf3">'
                . '<p style="margin:0;' . $font(14, '#0f172a', true) . '">' . $e($line['title']) . '</p>';
            foreach ($line['facts'] as $fact) {
                $certificateHtml .= '<p style="margin:0;' . $font(13, '#0f172a') . '">' . $e($fact) . '</p>';
            }
            foreach ($line['notes'] as $note) {
                $certificateHtml .= '<p style="margin:0;' . $font(13, '#c53b42') . '">' . $e($note) . '</p>';
            }
            $certificateHtml .= '<p style="margin:0;word-break:break-word;' . $font(13, '#5b6b80') . '">' . $e($line['file']) . '</p>'
                . ($line['url'] === '' ? '' :
                    '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;margin-top:8px"><tr>'
                    . '<td align="center" bgcolor="#eef4fd" style="background-color:#eef4fd;border:1px solid #1769e0;border-radius:6px;padding:7px 18px">'
                    . '<a href="' . $e($line['url']) . '" target="_blank" style="text-decoration:none;' . $font(14, '#1769e0', true) . '">'
                    . '<span style="color:#1769e0;text-decoration:none">เปิดใบเซอร์เพื่อปริ้น (2 หน้า)</span></a></td></tr></table>')
                . '</td></tr>';
        }
        $certificateHtml .= '</table></td></tr>';
    }

    $preheader = $requester . ' ขอ' . $typeLabel . ' ' . $qtyText . ' · ยอด ' . number_format($current) . ' เป็น ' . number_format($after);

    $html = '<!doctype html><html lang="th"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light"><title>' . $e($subject) . '</title>'
        // Same Prompt font as the website, for mail apps that load web fonts.
        // Classic Outlook ignores this and keeps the Tahoma set by the mso-* rules.
        . '<!--[if !mso]><!--><link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;600;700&amp;display=swap" rel="stylesheet">'
        . '<style>@import url("https://fonts.googleapis.com/css2?family=Prompt:wght@400;600;700&display=swap");</style><!--<![endif]-->'
        . '</head>'
        . '<body style="margin:0;padding:0;background-color:#eef3f9">'
        . '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all">' . $e($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#eef3f9" style="width:100%;background-color:#eef3f9"><tr>'
        . '<td align="center" style="padding:24px 12px">'
        . '<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" align="center"><tr><td><![endif]-->'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="width:100%;max-width:600px;background-color:#ffffff;border-collapse:collapse">'

        . '<tr><td bgcolor="#092b50" style="background-color:#092b50;padding:16px 28px">' . $table . '<tr>'
        . '<td align="left" style="' . $font(15, '#ffffff', true) . '">StudBolt Stock</td>'
        . '<td align="right" style="' . $font(13, '#b9cbe0') . '">คำขอ ' . $e($requestId) . '</td>'
        . '</tr></table></td></tr>'

        . '<tr><td style="padding:28px 28px 0">'
        . '<p style="margin:0;' . $font(24, '#0f172a', true) . '">คำขอ<span style="color:' . $color . '">' . $e($typeLabel) . '</span> รออนุมัติ</p>'
        . '<p style="margin:14px 0 0;' . $font(18, '#0f172a', true) . '">' . $e($skuLabel) . '</p>'
        . ($productName !== '' ? '<p style="margin:2px 0 0;' . $font(14, '#5b6b80') . '">' . $e($productName) . '</p>' : '')
        . '</td></tr>'

        . '<tr><td style="padding:20px 28px 0">' . $table . '<tr>'
        . $figure('คงเหลือตอนนี้', $figures[0], '#0f172a')
        . $figure($typeLabel, $figures[1], $color)
        . $figure($type === 'ADJUST' ? 'นับได้จริง' : 'หลังอนุมัติ', $figures[2], '#0f172a')
        . '</tr></table></td></tr>'

        . '<tr><td style="padding:12px 28px 0">' . $table . $detailRows . '</table></td></tr>'
        . $certificateHtml
        . $button
        . '<tr><td align="center" style="padding:20px 28px 24px;' . $font(12, '#64748b') . '">อีเมลนี้ส่งอัตโนมัติจากระบบ StudBolt Stock</td></tr>'
        . '</table>'
        . '<!--[if mso]></td></tr></table><![endif]-->'
        . '</td></tr></table></body></html>';

    $textRows = [
        'เลขคำขอ' => $requestId,
        'สินค้า' => $skuLabel . ($productName !== '' ? ' · ' . $productName : ''),
        'จำนวน' => $qtyText,
        'คงเหลือตอนนี้' => number_format($current) . ' ชิ้น',
        'หลังอนุมัติ' => number_format($after) . ' ชิ้น (' . $changeText . ')',
    ] + $details;
    $text = "คำขอ{$typeLabel} รออนุมัติ\n\n";
    foreach ($textRows as $label => $value) {
        $text .= $label . ': ' . $value . "\n";
    }
    if ($certificates !== null) {
        $text .= "\nใบเซอร์ stud และ nut\n" . ($certificateIntro !== '' ? $certificateIntro . "\n" : '');
        foreach ($certificateLines as $line) {
            $text .= '- ' . implode("\n  ", array_merge([$line['title']], $line['facts'], $line['notes'], [$line['file']], $line['url'] !== '' ? ['ปริ้น: ' . $line['url']] : [])) . "\n";
        }
    }
    if ($approveUrl !== '') {
        $text .= "\nเปิดหน้าอนุมัติ: " . $approveUrl . "\n";
    }

    return [$subject, $html, $text];
}
