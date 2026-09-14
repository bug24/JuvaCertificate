<?php

declare(strict_types=1);

require_once __DIR__ . '/../api/lib/certificate_identity_renderer.php';

function identity_test_assert(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function identity_test_image(string $path, int $width, int $height, callable $draw): void
{
    $image = imagecreatetruecolor($width, $height);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocatealpha($image, 0, 0, 0, 127));
    $draw($image);
    imagepng($image, $path);
    imagedestroy($image);
}

$dir = sys_get_temp_dir() . '/juva-identity-renderer-test';
if (!is_dir($dir) && !mkdir($dir, 0775, true)) throw new RuntimeException('Could not create identity test directory.');
$stamp = $dir . '/stamp.png';
$wide = $dir . '/wide.png';
$tall = $dir . '/tall.png';
$padded = $dir . '/padded.png';
$jpegSignature = $dir . '/white-background-signature.jpg';
$pngSignature = $dir . '/white-background-signature.png';

identity_test_image($stamp, 400, 240, static function ($image): void {
    $ink = imagecolorallocatealpha($image, 25, 85, 45, 0);
    imageellipse($image, 200, 120, 390, 230, $ink);
    imageellipse($image, 200, 120, 360, 200, $ink);
});
 $whiteSignature = imagecreatetruecolor(320, 100);
imagefilledrectangle($whiteSignature, 0, 0, 320, 100, imagecolorallocate($whiteSignature, 255, 255, 255));
imagefilledellipse($whiteSignature, 160, 50, 160, 22, imagecolorallocate($whiteSignature, 0, 0, 120));
imagejpeg($whiteSignature, $jpegSignature, 95); imagedestroy($whiteSignature);
identity_test_assert(signature_image_to_transparent_png($jpegSignature, $pngSignature), 'Uploaded signatures must convert to transparent PNG.');
$normalized = imagecreatefrompng($pngSignature);
identity_test_assert(((imagecolorat($normalized, 0, 0) >> 24) & 0x7F) >= 126, 'White signature background must become transparent.');
identity_test_assert(((imagecolorat($normalized, 160, 50) >> 24) & 0x7F) < 126, 'Visible signature ink must remain opaque.');
imagedestroy($normalized);
foreach ([$wide, $tall, $padded] as $index => $signature) {
    identity_test_image($signature, $index === 1 ? 90 : 900, $index === 1 ? 900 : 150, static function ($image): void {
        $red = imagecolorallocatealpha($image, 210, 0, 0, 0);
        imagefilledellipse($image, (int) (imagesx($image) / 2), (int) (imagesy($image) / 2), max(12, (int) (imagesx($image) * .22)), max(12, (int) (imagesy($image) * .22)), $red);
    });
}

foreach ([$wide, $tall, $padded] as $signature) {
    $canvas = imagecreatetruecolor(500, 400);
    $white = imagecolorallocate($canvas, 255, 255, 255);
    imagefilledrectangle($canvas, 0, 0, 500, 400, $white);
    certificate_render_stamp_with_signature($canvas, $stamp, $signature, 100, 80, 300, 180);
    for ($y = 0; $y < 400; $y++) for ($x = 0; $x < 500; $x++) {
        $rgb = imagecolorat($canvas, $x, $y) & 0xFFFFFF;
        $red = ($rgb >> 16) & 0xFF; $green = ($rgb >> 8) & 0xFF; $blue = $rgb & 0xFF;
        if ($red > 150 && $green < 80 && $blue < 80) identity_test_assert($x >= 145 && $x <= 355 && $y >= 182 && $y <= 231, 'Signature pixels must remain inside the stamp-relative safe zone.');
    }
    imagedestroy($canvas);
}

echo "CERTIFICATE STAMP SIGNATURE SAFE-ZONE: PASS\n";
