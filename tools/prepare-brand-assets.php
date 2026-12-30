<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

if (!extension_loaded('gd')) {
    fwrite(STDERR, "GD is required.\n");
    exit(1);
}

$root = dirname(__DIR__);

function load_png(string $path)
{
    $image = imagecreatefrompng($path);
    if (!$image) {
        throw new RuntimeException('Could not read ' . $path);
    }
    imagealphablending($image, false);
    imagesavealpha($image, true);
    return $image;
}

function whiten_black_background(string $source, string $dest): void
{
    $src = load_png($source);
    $width = imagesx($src);
    $height = imagesy($src);
    $out = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($out, 255, 255, 255);
    imagefilledrectangle($out, 0, 0, $width, $height, $white);

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgba = imagecolorat($src, $x, $y);
            $alpha = ($rgba >> 24) & 0x7F;
            $red = ($rgba >> 16) & 0xFF;
            $green = ($rgba >> 8) & 0xFF;
            $blue = $rgba & 0xFF;
            if ($alpha >= 110) {
                continue;
            }
            if ($red < 32 && $green < 32 && $blue < 32) {
                continue;
            }
            $color = imagecolorallocate($out, $red, $green, $blue);
            imagesetpixel($out, $x, $y, $color);
        }
    }

    imagepng($out, $dest, 6);
    imagedestroy($src);
    imagedestroy($out);
}

function resize_logo(string $source, int $size)
{
    $src = load_png($source);
    $width = imagesx($src);
    $height = imagesy($src);
    $out = imagecreatetruecolor($size, $size);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
    imagefilledrectangle($out, 0, 0, $size, $size, $transparent);
    imagealphablending($out, true);
    $scale = min($size / $width, $size / $height);
    $newW = (int) round($width * $scale);
    $newH = (int) round($height * $scale);
    $dstX = (int) (($size - $newW) / 2);
    $dstY = (int) (($size - $newH) / 2);
    imagecopyresampled($out, $src, $dstX, $dstY, 0, 0, $newW, $newH, $width, $height);
    imagedestroy($src);
    return $out;
}

function write_ico_from_png(string $pngPath, string $icoPath): void
{
    $png = file_get_contents($pngPath);
    $size = strlen($png);
    $header = pack('vvv', 0, 1, 1);
    $entry = pack('CCCCvvVV', 32, 32, 0, 0, 1, 32, $size, 22);
    file_put_contents($icoPath, $header . $entry . $png);
}

whiten_black_background($root . '/picture/telebirr-logo-495.png', $root . '/picture/telebirr-logo.png');
whiten_black_background($root . '/picture/commercial-bank-of-ethiopia-logo-2048.png', $root . '/picture/cbe-logo.png');

$logo = $root . '/picture/digital_equb_logo.png';
foreach ([32 => 'favicon-32.png', 180 => 'apple-touch-icon.png', 192 => 'favicon-192.png'] as $size => $name) {
    $resized = resize_logo($logo, $size);
    imagepng($resized, $root . '/picture/' . $name, 6);
    imagedestroy($resized);
}
write_ico_from_png($root . '/picture/favicon-32.png', $root . '/favicon.ico');
copy($root . '/picture/favicon-32.png', $root . '/favicon-32.png');
copy($root . '/picture/apple-touch-icon.png', $root . '/apple-touch-icon.png');

echo "assets-ready\n";
