<?php

declare(strict_types=1);

require_once __DIR__ . '/signature_image.php';

/** Draw a bordered cell with a bold caption and regular-weight content. */
function certificate_draw_caption_value_cell($image, int $x, int $y, int $width, int $height, string $caption, string $value, int $captionSize, int $valueSize, ?string $font, ?string $boldFont, string $color = '#242424', string $border = '#333333', string $align = 'left', int $padding = 8): void
{
    imagerectangle($image, $x, $y, $x + $width, $y + $height, certificate_color($image, $border));
    $captionHeight = min((int) floor($height * 0.42), max(30, $captionSize * 2 + 8));
    $draw = static function (string $text, int $left, int $top, int $boxWidth, int $boxHeight, int $size, ?string $face) use ($image, $color, $align, $padding): void {
        $availableWidth = max(1, $boxWidth - ($padding * 2));
        $size = max(9, $size);
        do {
            $lines = certificate_wrap_text($text, $availableWidth, $size, $face);
            $lineHeight = (int) ceil($size * 1.16);
            if (count($lines) * $lineHeight <= max($lineHeight, $boxHeight - 4) || $size <= 9) break;
            $size--;
        } while (true);
        $lines = array_slice($lines ?: [''], 0, max(1, (int) floor(max($lineHeight, $boxHeight - 4) / max(1, $lineHeight))));
        $totalHeight = count($lines) * $lineHeight;
        $baseline = $top + max(2, (int) floor(($boxHeight - $totalHeight) / 2)) + $size;
        foreach ($lines as $line) {
            $textX = $left + $padding;
            if ($align === 'center') $textX = $left + (int) floor($boxWidth / 2);
            elseif ($align === 'right') $textX = $left + $boxWidth - $padding;
            certificate_draw_text($image, $line, $textX, $baseline, $size, $color, $face, $align);
            $baseline += $lineHeight;
        }
    };
    $draw($caption, $x, $y + 2, $width, $captionHeight, $captionSize, $boldFont ?: $font);
    $draw($value, $x, $y + $captionHeight, $width, $height - $captionHeight - 2, $valueSize, $font);
}

/** Draw equipment details as regular values with bold labels on each line. */
function certificate_draw_labeled_detail_lines($image, int $x, int $y, int $width, int $height, array $details, int $size, ?string $font, ?string $boldFont, string $color = '#242424', int $padding = 8): void
{
    $lineCount = max(1, count($details));
    $lineHeight = max(1, (int) floor(($height - ($padding * 2)) / $lineCount));
    foreach (array_values($details) as $index => $detail) {
        $pairs = isset($detail[0]) && is_array($detail[0]) ? $detail : [$detail];
        $cursorX = $x + $padding;
        $baseline = $y + $padding + ($index * $lineHeight) + min($lineHeight - 1, $size);
        foreach ($pairs as $pair) {
            [$label, $value] = [(string) ($pair[0] ?? ''), (string) ($pair[1] ?? '')];
            $label .= $label !== '' && !str_ends_with($label, ':') ? ':' : '';
            $drawSize = $size;
            $available = $x + $width - $padding - $cursorX;
            while ($drawSize > 9 && certificate_text_width($label, $drawSize, $boldFont ?: $font) + certificate_text_width($value, $drawSize, $font) > $available) $drawSize--;
            certificate_draw_text($image, $label, $cursorX, $baseline, $drawSize, $color, $boldFont ?: $font);
            $cursorX += certificate_text_width($label, $drawSize, $boldFont ?: $font) + 5;
            if ($value !== '') certificate_draw_text($image, $value, $cursorX, $baseline, $drawSize, $color, $font);
            $cursorX += certificate_text_width($value, $drawSize, $font) + 18;
        }
    }
}

/** Draw separate cell lines so captions can be emphasized without bolding values. */
function certificate_draw_styled_text_cell($image, int $x, int $y, int $width, int $height, array $lines, array $boldIndexes, int $size, ?string $font, ?string $boldFont, string $color = '#242424', string $border = '#333333', string $align = 'left', int $padding = 8): void
{
    imagerectangle($image, $x, $y, $x + $width, $y + $height, certificate_color($image, $border));
    $lines = array_values($lines);
    if (!$lines) return;
    $slotHeight = max(1, (int) floor(($height - ($padding * 2)) / count($lines)));
    foreach ($lines as $index => $line) {
        $face = in_array($index, $boldIndexes, true) ? ($boldFont ?: $font) : $font;
        $top = $y + $padding + ($index * $slotHeight);
        $drawSize = $size;
        $availableWidth = max(1, $width - ($padding * 2));
        do {
            $wrapped = certificate_wrap_text((string) $line, $availableWidth, $drawSize, $face);
            $lineHeight = (int) ceil($drawSize * 1.16);
            if (count($wrapped) * $lineHeight <= $slotHeight || $drawSize <= 9) break;
            $drawSize--;
        } while (true);
        $wrapped = array_slice($wrapped ?: [''], 0, max(1, (int) floor($slotHeight / max(1, $lineHeight))));
        $total = count($wrapped) * $lineHeight;
        $baseline = $top + max(1, (int) floor(($slotHeight - $total) / 2)) + $drawSize;
        foreach ($wrapped as $row) {
            $textX = $x + $padding;
            if ($align === 'center') $textX = $x + (int) floor($width / 2);
            elseif ($align === 'right') $textX = $x + $width - $padding;
            certificate_draw_text($image, (string) $row, $textX, $baseline, $drawSize, $color, $face, $align);
            $baseline += $lineHeight;
        }
    }
}

function certificate_draw_inline_caption_value($image, int $x, int $baseline, int $width, string $caption, string $value, int $size, ?string $font, ?string $boldFont, string $color = '#242424', string $align = 'left', int $padding = 8): void
{
    $boldFont = $boldFont ?: $font;
    $size = max(9, $size);
    $gap = $caption !== '' && $value !== '' ? ' ' : '';
    while ($size > 9 && certificate_text_width($caption . $gap, $size, $boldFont) + certificate_text_width($value, $size, $font) > $width - ($padding * 2)) $size--;
    $total = certificate_text_width($caption . $gap, $size, $boldFont) + certificate_text_width($value, $size, $font);
    $startX = $x + $padding;
    if ($align === 'center') $startX = $x + (int) floor(($width - $total) / 2);
    elseif ($align === 'right') $startX = $x + $width - $padding - $total;
    certificate_draw_text($image, $caption . $gap, $startX, $baseline, $size, $color, $boldFont);
    certificate_draw_text($image, $value, $startX + certificate_text_width($caption . $gap, $size, $boldFont), $baseline, $size, $color, $font);
}

function certificate_draw_inline_segments($image, int $x, int $baseline, int $width, array $segments, int $size, ?string $font, ?string $boldFont, string $color = '#242424', int $padding = 8): void
{
    $boldFont = $boldFont ?: $font;
    $size = max(9, $size);
    $measure = static function (array $parts, int $fontSize) use ($font, $boldFont): int {
        $total = 0;
        foreach ($parts as $part) $total += certificate_text_width((string) ($part['text'] ?? ''), $fontSize, !empty($part['bold']) ? $boldFont : $font);
        return $total;
    };
    while ($size > 9 && $measure($segments, $size) > $width - ($padding * 2)) $size--;
    $cursorX = $x + $padding;
    foreach ($segments as $part) {
        $text = (string) ($part['text'] ?? '');
        $face = !empty($part['bold']) ? $boldFont : $font;
        certificate_draw_text($image, $text, $cursorX, $baseline, $size, $color, $face);
        $cursorX += certificate_text_width($text, $size, $face);
    }
}

/**
 * Composite the dynamically selected authenticator signature into the active
 * company stamp. Coordinates are normalized to the fitted stamp bounds, not
 * to the certificate page, so a template can safely resize or move the stamp.
 */
function certificate_render_stamp_with_signature($target, ?string $stampPath, ?string $signaturePath, int $x, int $y, int $width, int $height): void
{
    if (!$stampPath || !is_file($stampPath) || $width < 1 || $height < 1) return;
    $stampBytes = @file_get_contents($stampPath);
    $stamp = $stampBytes !== false ? @imagecreatefromstring($stampBytes) : false;
    if (!$stamp) return;

    $stampWidth = imagesx($stamp);
    $stampHeight = imagesy($stamp);
    // A modest global enlargement keeps the stamp more legible on every
    // certificate family while retaining its template-specific placement.
    $scale = min(($width * 1.08) / $stampWidth, ($height * 1.08) / $stampHeight);
    $drawWidth = max(1, (int) round($stampWidth * $scale));
    $drawHeight = max(1, (int) round($stampHeight * $scale));
    $centerX = $x + (int) floor($width / 2);
    $centerY = $y + (int) floor($height / 2);
    $drawX = $centerX - (int) floor($drawWidth / 2);
    $drawY = $centerY - (int) floor($drawHeight / 2);
    // Keep the slight enlargement inside the page canvas.
    $drawX = max(0, min($drawX, imagesx($target) - $drawWidth));
    $drawY = max(0, min($drawY, imagesy($target) - $drawHeight));
    imagecopyresampled($target, $stamp, $drawX, $drawY, 0, 0, $drawWidth, $drawHeight, $stampWidth, $stampHeight);
    imagedestroy($stamp);

    if (!$signaturePath || !is_file($signaturePath)) return;
    $signatureBytes = @file_get_contents($signaturePath);
    $signature = $signatureBytes !== false ? @imagecreatefromstring($signatureBytes) : false;
    if (!$signature) return;

    // Normalize legacy JPEG/WEBP signatures in memory as transparent artwork too.
    $signature = certificate_signature_transparent_canvas($signature);

    $sourceWidth = imagesx($signature);
    $sourceHeight = imagesy($signature);
    $bounds = certificate_visible_image_bounds($signature, $sourceWidth, $sourceHeight);
    if (!$bounds) { imagedestroy($signature); return; }

    // Lower-central signature safe zone, normalized to the actual fitted stamp.
    $zone = ['x' => 0.15, 'y' => 0.57, 'width' => 0.70, 'height' => 0.27];
    $zoneX = $drawX + (int) round($drawWidth * $zone['x']);
    $zoneY = $drawY + (int) round($drawHeight * $zone['y']);
    $zoneWidth = max(1, (int) round($drawWidth * $zone['width']));
    $zoneHeight = max(1, (int) round($drawHeight * $zone['height']));

    $visibleWidth = $bounds['right'] - $bounds['left'] + 1;
    $visibleHeight = $bounds['bottom'] - $bounds['top'] + 1;
    $signatureScale = min($zoneWidth / $visibleWidth, $zoneHeight / $visibleHeight);
    $signatureWidth = max(1, (int) floor($visibleWidth * $signatureScale));
    $signatureHeight = max(1, (int) floor($visibleHeight * $signatureScale));
    $signatureX = $zoneX + (int) floor(($zoneWidth - $signatureWidth) / 2);
    $signatureY = $zoneY + (int) floor(($zoneHeight - $signatureHeight) / 2);

    // The destination rectangle is entirely inside the normalized safe zone,
    // which is itself inside the fitted stamp; no visible signature pixels can escape.
    imagecopyresampled($target, $signature, $signatureX, $signatureY, $bounds['left'], $bounds['top'], $signatureWidth, $signatureHeight, $visibleWidth, $visibleHeight);
    imagedestroy($signature);
}

function certificate_signature_transparent_canvas($source)
{
    $width = imagesx($source); $height = imagesy($source);
    $canvas = imagecreatetruecolor($width, $height);
    imagealphablending($canvas, false); imagesavealpha($canvas, true);
    imagefilledrectangle($canvas, 0, 0, $width, $height, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
    for ($y = 0; $y < $height; $y++) for ($x = 0; $x < $width; $x++) {
        $pixel = imagecolorat($source, $x, $y);
        $alpha = ($pixel >> 24) & 0x7F;
        $red = ($pixel >> 16) & 0xFF; $green = ($pixel >> 8) & 0xFF; $blue = $pixel & 0xFF;
        $lightness = min($red, $green, $blue);
        if ($lightness >= 245) $alpha = 127;
        elseif ($lightness >= 220) $alpha = max($alpha, (int) round((($lightness - 220) / 25) * 127));
        imagesetpixel($canvas, $x, $y, imagecolorallocatealpha($canvas, $red, $green, $blue, $alpha));
    }
    imagedestroy($source);
    return $canvas;
}

function certificate_visible_image_bounds($image, int $width, int $height): ?array
{
    $left = $width; $top = $height; $right = -1; $bottom = -1;
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $pixel = imagecolorat($image, $x, $y);
            $alpha = ($pixel >> 24) & 0x7F;
            if ($alpha >= 126) continue;
            $left = min($left, $x); $top = min($top, $y);
            $right = max($right, $x); $bottom = max($bottom, $y);
        }
    }
    return $right < $left ? null : compact('left', 'top', 'right', 'bottom');
}
