<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);
$root = dirname(__DIR__);
$src = imagecreatefrompng($root . '/picture/digital_equb_logo.png');
$size = 180;
$out = imagecreatetruecolor($size, $size);
$bg = imagecolorallocate($out, 244, 248, 246);
imagefilledrectangle($out, 0, 0, $size, $size, $bg);
$width = imagesx($src);
$height = imagesy($src);
$scale = min(($size - 16) / $width, ($size - 16) / $height);
$newW = (int) round($width * $scale);
$newH = (int) round($height * $scale);
imagecopyresampled($out, $src, (int) (($size - $newW) / 2), (int) (($size - $newH) / 2), 0, 0, $newW, $newH, $width, $height);
imagepng($out, $root . '/picture/apple-touch-icon.png', 6);
copy($root . '/picture/apple-touch-icon.png', $root . '/apple-touch-icon.png');
echo "apple-ok\n";
