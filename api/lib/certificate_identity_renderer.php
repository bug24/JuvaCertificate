<?php

declare(strict_types=1);

require_once __DIR__ . '/signature_image.php';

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
    $scale = min($width / $stampWidth, $height / $stampHeight);
    $drawWidth = max(1, (int) round($stampWidth * $scale));
    $drawHeight = max(1, (int) round($stampHeight * $scale));
    $drawX = $x + (int) floor(($width - $drawWidth) / 2);
    $drawY = $y + (int) floor(($height - $drawHeight) / 2);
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
