<?php
declare(strict_types=1);

/*
 * Email notifications for managers.
 * Settings live in app/mail_config.php (see app/mail_config.example.php).
 * Mail is sent after the response has gone back to the browser where the
 * server allows it, and a mail failure never breaks the stock request.
 */

use PHPMailer\PHPMailer\PHPMailer;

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
    $to = array_values(array_filter(
        array_map('trim', (array) ($config['to'] ?? [])),
        static fn ($address) => filter_var($address, FILTER_VALIDATE_EMAIL) !== false
    ));
    if ($to === [] || trim((string) ($config['host'] ?? '')) === '') {
        return null;
    }
    $config['to'] = $to;
    $settings = $config;
    return $settings;
}

/** Queue one email to the managers; it is sent when the request finishes. */
function queue_manager_notification(string $subject, string $html, string $text): void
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
                send_manager_mail($mail[0], $mail[1], $mail[2]);
            }
        });
    }
    $queue->append([$subject, $html, $text]);
}

function send_manager_mail(string $subject, string $html, string $text): bool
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
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->AltBody = $text;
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
    $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $typeLabels = ['OUT' => 'เบิกออก', 'IN' => 'รับเข้า', 'ADJUST' => 'ปรับยอด'];
    $typeColors = ['OUT' => '#c53b42', 'IN' => '#07845d', 'ADJUST' => '#e07b12'];
    $roleLabels = ['stock_staff' => 'พนักงานคลัง', 'employee' => 'พนักงานเบิกสินค้า', 'manager' => 'ผู้จัดการ'];
    $type = (string) $request['type'];
    $typeLabel = $typeLabels[$type] ?? $type;
    $qty = (int) $request['qty'];
    $qtyText = $type === 'ADJUST'
        ? 'นับได้จริง ' . number_format($qty) . ' ชิ้น'
        : number_format($qty) . ' ชิ้น';
    $requester = trim((string) ($user['full_name'] ?? '')) ?: (string) ($user['username'] ?? '');
    $role = $roleLabels[$user['role'] ?? ''] ?? (string) ($user['role'] ?? '');
    $productName = trim(implode(' ', array_filter([
        (string) ($product['size_mm'] ?? ''),
        (string) ($product['grade'] ?? ''),
    ])));
    $siteUrl = rtrim((string) ($config['site_url'] ?? ''), '/');
    $approveUrl = $siteUrl !== '' ? $siteUrl . '/index.php?page=accounts#stock-requests' : '';

    $rows = [
        'ผู้ขอ' => $requester . ' (' . ($user['username'] ?? '') . ') · ' . $role,
        'ประเภท' => $typeLabel,
        'สินค้า' => $product['sku'] . ($productName !== '' ? ' · ' . $productName : ''),
        'จำนวน' => $qtyText,
        'คงเหลือในระบบตอนนี้' => number_format((int) $product['qty']) . ' ชิ้น',
        'เลขที่ใบงาน' => $request['job_ref'] !== '' ? $request['job_ref'] : '-',
        'หมายเหตุ' => $request['note'] !== '' ? $request['note'] : '-',
        'เวลา' => date('d/m/Y H:i') . ' น.',
        'เลขคำขอ' => '#' . (int) $request['id'],
    ];

    $subject = '[StudBolt Stock] คำขอ' . $typeLabel . ' ' . $qtyText . ' · ' . $product['sku'] . ' รออนุมัติ';

    $tableRows = '';
    foreach ($rows as $label => $value) {
        $tableRows .= '<tr><td style="padding:8px 12px;color:#64748b;white-space:nowrap;vertical-align:top;border-bottom:1px solid #eef2f7">'
            . $e($label) . '</td><td style="padding:8px 12px;color:#0f172a;font-weight:600;border-bottom:1px solid #eef2f7">'
            . nl2br($e($value)) . '</td></tr>';
    }
    $button = $approveUrl !== ''
        ? '<p style="margin:24px 0 0"><a href="' . $e($approveUrl) . '" style="display:inline-block;background:#1769e0;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:600">เปิดหน้าอนุมัติคำขอ</a></p>'
        : '';
    $html = '<!doctype html><html lang="th"><body style="margin:0;background:#f1f5fa;font-family:Tahoma,Arial,sans-serif">'
        . '<div style="max-width:560px;margin:0 auto;padding:24px 16px">'
        . '<div style="background:#092b50;color:#ffffff;border-radius:14px 14px 0 0;padding:18px 22px">'
        . '<div style="font-size:13px;opacity:.7">StudBolt Stock</div>'
        . '<div style="font-size:20px;font-weight:700;margin-top:4px">มีคำขอ<span style="color:' . $typeColors[$type] . ';background:#ffffff;border-radius:6px;padding:0 8px;margin:0 6px">' . $e($typeLabel) . '</span>รออนุมัติ</div>'
        . '</div>'
        . '<div style="background:#ffffff;border-radius:0 0 14px 14px;padding:12px 10px 22px">'
        . '<table role="presentation" style="width:100%;border-collapse:collapse;font-size:14px">' . $tableRows . '</table>'
        . '<div style="padding:0 12px">' . $button . '</div>'
        . '</div>'
        . '<p style="color:#94a3b8;font-size:12px;text-align:center;margin-top:16px">อีเมลนี้ส่งอัตโนมัติจากระบบ StudBolt Stock</p>'
        . '</div></body></html>';

    $text = "มีคำขอ{$typeLabel}รออนุมัติ\n\n";
    foreach ($rows as $label => $value) {
        $text .= $label . ': ' . $value . "\n";
    }
    if ($approveUrl !== '') {
        $text .= "\nเปิดหน้าอนุมัติ: " . $approveUrl . "\n";
    }

    queue_manager_notification($subject, $html, $text);
}
