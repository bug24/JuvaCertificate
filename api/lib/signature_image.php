<?php

declare(strict_types=1);

/** Convert an uploaded signature to a transparent PNG, removing white paper backgrounds. */
function signature_image_to_transparent_png(string $sourcePath, string $destinationPath): bool
{
    $bytes = @file_get_contents($sourcePath);
    $source = $bytes !== false ? @imagecreatefromstring($bytes) : false;
    if (!$source) return false;

    $width = imagesx($source); $height = imagesy($source);
    $output = imagecreatetruecolor($width, $height);
    imagealphablending($output, false);
    imagesavealpha($output, true);
    $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
    imagefilledrectangle($output, 0, 0, $width, $height, $transparent);

    for ($y = 0; $y < $height; $y++) for ($x = 0; $x < $width; $x++) {
        $pixel = imagecolorat($source, $x, $y);
        $alpha = ($pixel >> 24) & 0x7F;
        $red = ($pixel >> 16) & 0xFF; $green = ($pixel >> 8) & 0xFF; $blue = $pixel & 0xFF;
        $lightness = min($red, $green, $blue);
        // Fade near-white paper pixels to transparent to avoid a visible box/halo.
        if ($lightness >= 245) $alpha = 127;
        elseif ($lightness >= 220) $alpha = max($alpha, (int) round((($lightness - 220) / 25) * 127));
        imagesetpixel($output, $x, $y, imagecolorallocatealpha($output, $red, $green, $blue, $alpha));
    }

    $written = imagepng($output, $destinationPath, 6);
    imagedestroy($output); imagedestroy($source);
    return $written;
}
