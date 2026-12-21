<?php
declare(strict_types=1);

function defaultQrLabelSettings(): array
{
    return [
        'qr_size_mm' => 20,
        'label_size' => '70x50',
        'fields' => ['jde', 'size', 'material', 'coating', 'location'],
        'layout' => 'horizontal',
        'color_dark' => '#102a43',
        'color_light' => '#ffffff',
        'show_logo' => false,
        'paper_size' => 'A4',
    ];
}

function qrLabelFieldOptions(): array
{
    return [
        'size' => 'Size',
        'diameter' => 'Diameter',
        'length' => 'Length',
        'material' => 'Material',
        'thread' => 'Thread',
        'coating' => 'Coating',
        'nuts' => 'Nuts',
        'washers' => 'Washers',
        'jde' => 'JDE',
        'location' => 'Location',
    ];
}

function normalizeQrLabelSettings($settings): array
{
    if (!is_array($settings)) {
        throw new InvalidArgumentException('รูปแบบการตั้งค่าฉลาก QR ไม่ถูกต้อง');
    }

    $qrSize = $settings['qr_size_mm'] ?? null;
    if (!is_int($qrSize) || !in_array($qrSize, [20, 25, 30, 35, 40], true)) {
        throw new InvalidArgumentException('ขนาด QR Code ไม่ถูกต้อง');
    }

    $labelSize = $settings['label_size'] ?? null;
    if (!is_string($labelSize) || !in_array($labelSize, ['50x30', '60x40', '70x50'], true)) {
        throw new InvalidArgumentException('ขนาดฉลากไม่ถูกต้อง');
    }

    $allowedFields = array_keys(qrLabelFieldOptions());
    $fields = $settings['fields'] ?? null;
    if (!is_array($fields)) {
        throw new InvalidArgumentException('ฟิลด์บนฉลากไม่ถูกต้อง');
    }
    foreach ($fields as $field) {
        if (!is_string($field) || !in_array($field, $allowedFields, true)) {
            throw new InvalidArgumentException('พบฟิลด์บนฉลากที่ไม่รองรับ');
        }
    }

    $layout = $settings['layout'] ?? null;
    if (!is_string($layout) || !in_array($layout, ['horizontal', 'vertical'], true)) {
        throw new InvalidArgumentException('รูปแบบการจัดวางฉลากไม่ถูกต้อง');
    }

    $colorDark = $settings['color_dark'] ?? null;
    $colorLight = $settings['color_light'] ?? null;
    if (!is_string($colorDark) || !preg_match('/^#[0-9a-f]{6}$/iD', $colorDark)
        || !is_string($colorLight) || !preg_match('/^#[0-9a-f]{6}$/iD', $colorLight)
        || strcasecmp($colorDark, $colorLight) === 0) {
        throw new InvalidArgumentException('สี QR Code ไม่ถูกต้อง');
    }

    $showLogo = $settings['show_logo'] ?? null;
    if (!is_bool($showLogo)) {
        throw new InvalidArgumentException('สถานะโลโก้ไม่ถูกต้อง');
    }

    $paperSize = $settings['paper_size'] ?? null;
    if (!is_string($paperSize) || !in_array($paperSize, ['A4', 'A4-landscape', 'A5', 'Letter'], true)) {
        throw new InvalidArgumentException('ขนาดกระดาษไม่ถูกต้อง');
    }

    return [
        'qr_size_mm' => $qrSize,
        'label_size' => $labelSize,
        'fields' => array_values(array_unique($fields)),
        'layout' => $layout,
        'color_dark' => strtoupper($colorDark),
        'color_light' => strtoupper($colorLight),
        'show_logo' => $showLogo,
        'paper_size' => $paperSize,
    ];
}

function loadQrLabelSettings(PDO $pdo): array
{
    $storedSettings = $pdo->query(
        'SELECT settings_json FROM qr_label_settings WHERE id = 1'
    )->fetchColumn();
    if ($storedSettings === false) {
        return defaultQrLabelSettings();
    }

    try {
        $decodedSettings = json_decode((string) $storedSettings, true, 512, JSON_THROW_ON_ERROR);
        $normalizedSettings = normalizeQrLabelSettings($decodedSettings);
        if ($normalizedSettings['fields'] === ['size', 'material', 'coating', 'location']) {
            $normalizedSettings['fields'] = defaultQrLabelSettings()['fields'];
        }
        return $normalizedSettings;
    } catch (JsonException | InvalidArgumentException $exception) {
        throw new RuntimeException('การตั้งค่าฉลาก QR ในฐานข้อมูลไม่ถูกต้อง กรุณาให้ผู้ดูแลระบบตรวจสอบ');
    }
}
