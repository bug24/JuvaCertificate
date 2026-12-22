<?php
require_once __DIR__ . '/../mappers/sling_clamp_general_mapper.php';
require_once __DIR__ . '/endless_round_webbing_sling.php';
require_once __DIR__ . '/flat_webbing_sling.php';

function sling_clamp_general_render_certificate_pdf(string $path, array $payload): void
{
    if (strcasecmp(trim((string) ($payload['category_name'] ?? '')), 'Horizontal Clamp') === 0) {
        $payload['layout_profile'] = 'sling_clamp_general';
        flat_webbing_sling_render_certificate_pdf($path, $payload);
        return;
    }
    $im = imagecreatetruecolor(1654, 2339);
    imagefilledrectangle($im, 0, 0, 1654, 2339, certificate_color($im, '#FFFFFF'));
    $font = certificate_find_font(false);
    $bold = certificate_find_font(true) ?: $font;
    $ink = '#242424';
    $cell = static function (string $text, int $x, int $y, int $w, int $h, bool $heading = false) use ($im, $bold, $font, $ink): void {
        imagerectangle($im, $x, $y, $x + $w, $y + $h, certificate_color($im, $ink));
        ccu_draw_text_fit($im, $text, $x + 8, $y + 6, $w - 16, $h - 12, 21, $ink, $heading ? $bold : $font, false, 'left');
    };
    certificate_draw_text($im, 'JUVA-OIL SERVICES (NIG) LIMITED', 827, 125, 38, $ink, $bold, 'center');
    certificate_draw_text($im, 'REPORT OF THOROUGH EXAMINATION', 827, 205, 30, $ink, $bold, 'center');
    certificate_draw_status_badge($im, (string) ($payload['status'] ?? 'VALID'), 1364, 235, 177, 60, $bold);
    $x = 105; $y = 345; $w = 1444;
    foreach ([
        'REPORT NUMBER' => (string) $payload['certificate_number'],
        'CLIENT' => (string) $payload['client_name'],
        'EQUIPMENT' => (string) $payload['equipment_name'],
        'DESCRIPTION' => (string) ($payload['fields']['equipment_description'] ?? ''),
        'EXAMINATION DATE' => (string) $payload['examination_date'],
        'NEXT EXAMINATION DATE' => (string) $payload['next_examination_date'],
    ] as $label => $value) {
        $cell($label, $x, $y, 440, 65, true); $cell($value, $x + 440, $y, $w - 440, 65); $y += 65;
    }
    $rows = $payload['field_rows'] ?? [];
    $rowHeight = min(75, (int) floor((1640 - $y) / max(1, count($rows))));
    if ($rowHeight < 38) throw new RuntimeException('Certificate fields exceed the available page space.');
    foreach ($rows as $row) {
        $cell((string) $row['label'], $x, $y, 440, $rowHeight, true);
        $cell((string) $row['value'], $x + 440, $y, $w - 440, $rowHeight); $y += $rowHeight;
    }
    $y += 20;
    $cell("INSPECTOR\n" . (string) $payload['inspector_name'] . "\n" . (string) $payload['inspector_qualification'], $x, $y, 722, 140);
    $cell("AUTHENTICATOR\n" . (string) ($payload['fields']['authenticator_name'] ?? '') . "\n" . (string) ($payload['fields']['authenticator_qualification'] ?? ''), $x + 722, $y, 722, 140);
    $y += 155;
    $auth = $payload['authentication'] ?? [];
    certificate_render_stamp_with_signature($im, $auth['company_stamp_path'] ?? null, $auth['authenticator_signature_path'] ?? null, $x + 440, $y, 420, 180);
    if (!empty($auth['inspector_signature_path']) && is_file($auth['inspector_signature_path'])) {
        $bytes = @file_get_contents($auth['inspector_signature_path']);
        $signature = $bytes !== false ? @imagecreatefromstring($bytes) : false;
        if ($signature) {
            $signature = certificate_signature_transparent_canvas($signature);
            $scale = min(340 / imagesx($signature), 125 / imagesy($signature));
            imagecopyresampled($im, $signature, $x, $y + 10, 0, 0, max(1, (int) (imagesx($signature) * $scale)), max(1, (int) (imagesy($signature) * $scale)), imagesx($signature), imagesy($signature));
            imagedestroy($signature);
        }
    }
    if (class_exists('QRCode') && !empty($payload['verification_url'])) {
        $qr = QRCode::getMinimumQRCode((string) $payload['verification_url'], QR_ERROR_CORRECT_LEVEL_M);
        $count = $qr->getModuleCount(); $module = max(1, (int) floor(250 / ($count + 8)));
        $qx = $x + $w - 280; $qy = $y + 5;
        $black = certificate_color($im, '#000000');
        for ($r = 0; $r < $count; $r++) for ($c = 0; $c < $count; $c++) {
            if ($qr->isDark($r, $c)) imagefilledrectangle($im, $qx + ($c + 4) * $module, $qy + ($r + 4) * $module, $qx + ($c + 5) * $module - 1, $qy + ($r + 5) * $module - 1, $black);
        }
    }
    $jpg = preg_replace('/\.pdf$/i', '.jpg', $path) ?: $path . '.jpg';
    imagejpeg($im, $jpg, 94);
    imagedestroy($im);
    certificate_create_jpeg_pdf($path, $jpg);
}
