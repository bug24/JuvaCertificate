<?php
require_once __DIR__ . '/../mappers/endless_round_webbing_sling_mapper.php';
require_once __DIR__ . '/../../lib/certificate_identity_renderer.php';

function endless_round_webbing_sling_render_certificate_pdf(string $path, array $p): void
{
    $im = imagecreatetruecolor(1654, 2339);
    imagefilledrectangle($im, 0, 0, 1654, 2339, certificate_color($im, '#FFFFFF'));
    $font = certificate_find_font(false);
    $bold = certificate_find_font(true) ?: $font;
    $ink = '#242424';
    $line = '#333333';
    $asset = certificate_runtime_asset('assets/certificates/endless-round-webbing-sling');
    $field = static function (string $key, string $fallback = '') use ($p): string {
        $value = trim((string) ($p['fields'][$key] ?? ''));
        return $value !== '' ? $value : $fallback;
    };
    $text = static function ($im, string $value, int $x, int $y, int $size, ?string $font, string $align = 'left') use ($ink): void {
        certificate_draw_text($im, $value, $x, $y, $size, $ink, $font, $align);
    };
    $fit = static function ($im, string $value, int $x, int $y, int $w, int $h, int $size, ?string $font, string $align = 'left') use ($ink): void {
        ccu_draw_text_fit($im, $value, $x, $y, $w, $h, $size, $ink, $font, false, $align);
    };
    $cell = static function ($im, int $x, int $y, int $w, int $h, string $value, int $size, ?string $font, string $align = 'left') use ($line, $fit): void {
        imagerectangle($im, $x, $y, $x + $w, $y + $h, certificate_color($im, $line));
        $fit($im, $value, $x + 2, $y + 2, $w - 4, $h - 4, $size, $font, $align);
    };
    $put = static function ($im, string $file, int $x, int $y, int $w, int $h): void {
        if (!is_file($file)) { return; }
        $bytes = @file_get_contents($file);
        $src = $bytes !== false ? @imagecreatefromstring($bytes) : false;
        if (!$src) { return; }
        $scale = min($w / imagesx($src), $h / imagesy($src));
        $dw = (int) round(imagesx($src) * $scale);
        $dh = (int) round(imagesy($src) * $scale);
        imagecopyresampled($im, $src, $x + (int) (($w - $dw) / 2), $y + (int) (($h - $dh) / 2), 0, 0, $dw, $dh, imagesx($src), imagesy($src));
        imagedestroy($src);
    };
    $roundedBox = static function ($im, int $x1, int $y1, int $x2, int $y2, int $radius, string $fill, string $border): void {
        $fillColor = certificate_color($im, $fill); $borderColor = certificate_color($im, $border);
        imagefilledrectangle($im, $x1 + $radius, $y1, $x2 - $radius, $y2, $fillColor);
        imagefilledrectangle($im, $x1, $y1 + $radius, $x2, $y2 - $radius, $fillColor);
        imagefilledellipse($im, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $fillColor);
        imagefilledellipse($im, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $fillColor);
        imagefilledellipse($im, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $fillColor);
        imagefilledellipse($im, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $fillColor);
        imageline($im, $x1 + $radius, $y1, $x2 - $radius, $y1, $borderColor); imageline($im, $x1 + $radius, $y2, $x2 - $radius, $y2, $borderColor);
        imageline($im, $x1, $y1 + $radius, $x1, $y2 - $radius, $borderColor); imageline($im, $x2, $y1 + $radius, $x2, $y2 - $radius, $borderColor);
        imagearc($im, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, 180, 270, $borderColor); imagearc($im, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, 270, 360, $borderColor);
        imagearc($im, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, 90, 180, $borderColor); imagearc($im, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, 0, 90, $borderColor);
    };    $tick = static function ($im, int $x, int $y, int $w, int $h): void {
        $color = certificate_color($im, '#111111');
        imagesetthickness($im, 5);
        imageline($im, $x + (int) ($w * .25), $y + (int) ($h * .55), $x + (int) ($w * .43), $y + (int) ($h * .73), $color);
        imageline($im, $x + (int) ($w * .43), $y + (int) ($h * .73), $x + (int) ($w * .78), $y + (int) ($h * .27), $color);
        imagesetthickness($im, 1);
    };
    $yn = static function ($im, int $x, int $y, int $w, int $h, string $question, string $value) use ($cell, $bold, $font, $tick): void {
        $questionW = $w - 260;
        $cell($im, $x, $y, $questionW, $h, $question, 17, $font);
        $cell($im, $x + $questionW, $y, 65, $h, 'YES', 16, $bold, 'center');
        $cell($im, $x + $questionW + 65, $y, 65, $h, '', 16, $font, 'center');
        $cell($im, $x + $questionW + 130, $y, 65, $h, 'NO', 16, $bold, 'center');
        $cell($im, $x + $questionW + 195, $y, 65, $h, '', 16, $font, 'center');
        if (strtolower(trim($value)) === 'yes') { $tick($im, $x + $questionW + 65, $y, 65, $h); }
        if (strtolower(trim($value)) === 'no') { $tick($im, $x + $questionW + 195, $y, 65, $h); }
    };

    $put($im, certificate_runtime_asset('logo.png'), 50, 25, 330, 170);
    $put($im, $asset . '/leea-logo.png', 1370, 45, 185, 125);
    $roundedBox($im, 400, 65, 1250, 155, 18, '#FFFFFF', $line);
    $text($im, 'JUVA-OIL SERVICES (NIG) LIMITED', 810, 125, 38, $bold, 'center');
    $text($im, 'CERTIFICATE OF THOROUGH EXAMINATION', 827, 210, 30, $bold, 'center');
    $status = strtoupper((string) ($p['status'] ?? 'VALID'));
    certificate_draw_status_badge($im, $status, 1364, 180, 177, 60, $bold, 21);
    $reg = [
        "This report complies with the Lifting Equipment Engineers Association's technical requirements",
        'The Lifting Operations and Lifting Equipment Regulations 1998 SI NO.2307',
        'The Supply of Machinery (Safety) Regulation 1992 SI NO.3073',
        'The Provision and Use of Work Equipment Regulations 1998 SI NO.2306',
        'Nigeria Factories Act CAP F1 LFN, 2004',
    ];
    foreach ($reg as $i => $r) { $text($im, $r, 827, 245 + ($i * 22), 14, $font, 'center'); }

    $x = 105; $y = 345; $w = 1444;
    $meta = [$w / 3, $w / 3, $w - (2 * (int) ($w / 3))];
    $cx = $x;
    foreach ([
        "DATE OF THOROUGH EXAMINATION\n" . endless_round_webbing_sling_date((string) $p['examination_date']),
        "DATE OF REPORT\n" . endless_round_webbing_sling_date((string) $p['report_date']),
        "CERTIFICATE NUMBER\n" . (string) $p['certificate_number'],
    ] as $i => $value) { $cw = (int) $meta[$i]; $cell($im, $cx, $y, $cw, 78, $value, 18, $bold, 'center'); $cx += $cw; }
    $y += 78;
    $cell($im, $x, $y, 722, 105, "NAME AND ADDRESS OF EMPLOYER FOR WHOM THE THOROUGH EXAMINATION WAS MADE:\n" . strtoupper((string) $p['client_name']) . "\n" . strtoupper((string) $p['client_address']), 18, $font);
    $cell($im, $x + 722, $y, 722, 105, "ADDRESS OF PREMISES WHERE EXAMINATION WAS MADE\n" . strtoupper($field('premises_address')), 18, $font);
    $y += 105;
    $equipmentW = 780; $loadW = 220; $manufactureW = 220; $lastExamW = $w - $equipmentW - $loadW - $manufactureW; $equipmentH = 170;
    imagerectangle($im, $x, $y, $x + $equipmentW, $y + $equipmentH, certificate_color($im, $line));
    $equipmentType = strtoupper($field('equipment_type', (string) $p['equipment_name']));
    $equipmentDetails = "Equipment: {$equipmentType}\nDescription: " . strtoupper($field('equipment_description')) . "\nLength: " . strtoupper($field('length')) . "\nManufacturer: " . strtoupper($field('manufacturer')) . "\nI.D. Number: " . strtoupper($field('equipment_id_number', (string) $p['asset_code'])) . "\nStandard: " . strtoupper($field('standard'));
    $fit($im, 'Description and identification of the equipment:', $x + 8, $y + 26, $equipmentW - 16, 28, 17, $bold);
    $fit($im, $equipmentDetails, $x + 8, $y + 55, $equipmentW - 16, $equipmentH - 62, 17, $font);
    $loadX = $x + $equipmentW;
    $cell($im, $loadX, $y, $loadW, $equipmentH, "SAFE WORKING LOAD(S):\n\n" . strtoupper($field('safe_working_load')), 17, $bold, 'center');
    $cell($im, $loadX + $loadW, $y, $manufactureW, $equipmentH, "DATE OF MANUFACTURE IF KNOWN:\n\n" . endless_round_webbing_sling_date($field('date_of_manufacture')), 15, $font, 'center');
    $cell($im, $loadX + $loadW + $manufactureW, $y, $lastExamW, $equipmentH, "DATE OF LAST THOROUGH EXAMINATION:\n\n" . endless_round_webbing_sling_date($field('date_of_last_examination')), 15, $font, 'center');
    $y += $equipmentH;

    $half = (int) ($w / 2); $checkY = $y; $checkUnitH = 46; $checkHeaderH = 32;
    $yn($im, $x, $checkY, $half, 108, 'Is this the first examination after installation or assembly at a new site or location?', $field('first_examination_after_installation'));
    $yn($im, $x, $checkY + 108, $half, 108, 'If the answer to the above question is YES has the equipment been installed correctly?', $field('installed_correctly'));
    $cell($im, $x + $half, $checkY, $w - $half, $checkHeaderH, 'Was the examination carried out?', 16, $bold);
    $yn($im, $x + $half, $checkY + $checkHeaderH, $w - $half, $checkUnitH, 'Within an interval of 6 months?', $field('examined_within_six_months'));
    $yn($im, $x + $half, $checkY + $checkHeaderH + $checkUnitH, $w - $half, $checkUnitH, 'Within an interval of 12 months?', $field('examined_within_twelve_months'));
    $yn($im, $x + $half, $checkY + $checkHeaderH + ($checkUnitH * 2), $w - $half, $checkUnitH, 'In accordance with an examination scheme?', $field('examined_under_scheme'));
    $yn($im, $x + $half, $checkY + $checkHeaderH + ($checkUnitH * 3), $w - $half, $checkUnitH, 'After the occurrence of exceptional circumstances?', $field('examined_after_exceptional_circumstances'));
    $y += 216;

    $cell($im, $x, $y, $w, 62, 'Identification of any part found to have a defect which is or could become a danger to persons and a description of the defect (if none state NONE): ' . strtoupper($field('defect_description', 'NONE')), 16, $font); $y += 62;
    $yn($im, $x, $y, $w, 48, 'Is the above a defect which is of immediate danger to persons?', $field('defect_immediate_danger')); $y += 48;
    $futureDanger = endless_round_webbing_sling_boolean($field('defect_future_danger')) === 'Yes'
        ? 'YES'
        : 'NONE (If YES state the date by when)';
    $cell($im, $x, $y, 1050, 48, 'Is the above a defect which is not yet but could become a danger to persons: ' . $futureDanger, 15, $font);
    $cell($im, $x + 1050, $y, $w - 1050, 48, 'YES by: ' . endless_round_webbing_sling_date($field('action_due_date')), 15, $font, 'center'); $y += 48;
    foreach ([
        ['Particulars of any repair, renewal or alteration required to remedy the defect identified above: ', 'repair_required', 50],
        ['Particulars of any tests carried out as part of the examination (if none state NONE): ', 'tests_carried_out', 54],
        ['Observations / additional comments relative to this thorough examination: ', 'observations', 54],
    ] as $row) {
        $cell($im, $x, $y, $w, $row[2], $row[0] . strtoupper($field($row[1], 'NONE')), 15, $font);
        $y += $row[2];
    }
    $yn($im, $x, $y, $w, 50, 'IS THIS EQUIPMENT FIT FOR PURPOSE?', $field('fit_for_purpose')); $y += 50;
    $signW = (int) ($w / 3); $signH = 104;
    $cell($im, $x, $y, $signW, $signH, "Name & Qualifications of person making this report:\n" . strtoupper((string) $p['inspector_name']) . "\n" . strtoupper((string) $p['inspector_qualification']) . "\nSignature:", 15, $font);
    $cell($im, $x + $signW, $y, $signW, $signH, "Name of person signing or authenticating this report on behalf of the author:\nName: " . strtoupper($field('authenticator_name')) . "\n" . strtoupper($field('authenticator_qualification')) . "\nSignature:", 14, $font);
    $cell($im, $x + ($signW * 2), $y, $w - ($signW * 2), $signH, "Latest date by which next thorough examination must be carried out:\n\n" . endless_round_webbing_sling_date((string) $p['next_examination_date']), 15, $bold, 'center');
    $authentication = is_array($p['authentication'] ?? null) ? $p['authentication'] : [];
    if (!empty($authentication['inspector_signature_path'])) { $put($im, (string) $authentication['inspector_signature_path'], $x + 135, $y + 54, 250, 42); }
    $y += $signH;
    $company = $p['company'];
    $companyAddress = (string) $company['operational'];
    $footer = 'Name and address of employer of persons making and authenticating this report: ' . strtoupper((string) $company['name']) . "\nAddress: " . $companyAddress . "\nMobile Phone: " . (string) $company['phone'] . ' Email: ' . (string) $company['email'] . ', website: ' . (string) $company['website'];
    $cell($im, $x, $y, $w, 78, $footer, 14, $font);
    $y += 98;
    $put($im, $asset . '/bsi-logo.png', $x, $y, 125, 80);
    $put($im, $asset . '/leea-logo.png', $x + 145, $y, 115, 80);
    $put($im, $asset . '/asnt-logo.png', $x + 280, $y, 145, 80);
    certificate_render_stamp_with_signature($im, $authentication['company_stamp_path'] ?? null, $authentication['authenticator_signature_path'] ?? null, $x + 555, $y + 4, 620, 220);

    if (class_exists('QRCode')) {
        $qr = QRCode::getMinimumQRCode((string) $p['verification_url'], QR_ERROR_CORRECT_LEVEL_M);
        $count = (int) $qr->getModuleCount(); $module = 6; $quiet = 5; $size = ($count + 8) * $module;
        $boxPad = 18; $boxW = $size + ($boxPad * 2); $boxH = $size + 92;
        $qx = $x + $w - $boxW + $boxPad; $qy = $y - 12 + $boxPad;
        imagefilledrectangle($im, $qx - $boxPad, $qy - $boxPad, $qx - $boxPad + $boxW, $qy - $boxPad + $boxH, certificate_color($im, '#FFFFFF'));
        imagerectangle($im, $qx - $boxPad, $qy - $boxPad, $qx - $boxPad + $boxW, $qy - $boxPad + $boxH, certificate_color($im, '#555555'));
        imagefilledrectangle($im, $qx, $qy, $qx + $size, $qy + $size, certificate_color($im, '#FFFFFF'));
        for ($r = 0; $r < $count; $r++) { for ($c = 0; $c < $count; $c++) { if ($qr->isDark($r, $c)) { imagefilledrectangle($im, $qx + (($c + $quiet) * $module), $qy + (($r + $quiet) * $module), $qx + (($c + $quiet + 1) * $module) - 1, $qy + (($r + $quiet + 1) * $module) - 1, certificate_color($im, '#000000')); } } }
        $text($im, 'VERIFY WITH INTEGRITY', $qx + (int) ($size / 2), $qy + $size + 25, 16, $bold, 'center');
        $text($im, 'Scan to verify JUVA Oil live records', $qx + (int) ($size / 2), $qy + $size + 50, 13, $font, 'center');
        $text($im, 'cert.juvaoil.com', $qx + (int) ($size / 2), $qy + $size + 73, 12, $bold, 'center');
    }
    if ($y + 190 > 2295) { throw new RuntimeException('Endless Round Webbing Sling certificate content exceeds one A4 page.'); }
    $jpg = preg_replace('/\.pdf$/i', '.jpg', $path) ?: $path . '.jpg';
    imagejpeg($im, $jpg, 94);
    imagedestroy($im);
    certificate_create_jpeg_pdf($path, $jpg);
}
