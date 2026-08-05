<?php
/**
 * Generate logo.png (256x256) and logo.ico (ICO binary format) matching the logo.svg design.
 */

$size = 256;
$img = imagecreatetruecolor($size, $size);

// Enable alpha blending
imagealphablending($img, false);
imagesavealpha($img, true);

$transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
imagefill($img, 0, 0, $transparent);

imagealphablending($img, true);

// Colors for Gold Gradient (#D4A843 -> #E8C76A)
$goldStart = [212, 168, 67];  #D4A843
$goldEnd   = [232, 199, 106]; #E8C76A
$black     = imagecolorallocate($img, 13, 13, 13); #0D0D0D

$radius = 45; // rounded corner radius

// Draw rounded rectangle background with vertical gradient
for ($y = 0; $y < $size; $y++) {
    $ratio = $y / $size;
    $r = (int)($goldStart[0] + ($goldEnd[0] - $goldStart[0]) * $ratio);
    $g = (int)($goldStart[1] + ($goldEnd[1] - $goldStart[1]) * $ratio);
    $b = (int)($goldStart[2] + ($goldEnd[2] - $goldStart[2]) * $ratio);
    $col = imagecolorallocate($img, $r, $g, $b);

    for ($x = 0; $x < $size; $x++) {
        // Check rounded corners
        $inside = true;

        if ($x < $radius && $y < $radius) {
            $inside = ((($x - $radius) ** 2 + ($y - $radius) ** 2) <= $radius ** 2);
        } elseif ($x >= ($size - $radius) && $y < $radius) {
            $inside = ((($x - ($size - $radius)) ** 2 + ($y - $radius) ** 2) <= $radius ** 2);
        } elseif ($x < $radius && $y >= ($size - $radius)) {
            $inside = ((($x - $radius) ** 2 + ($y - ($size - $radius)) ** 2) <= $radius ** 2);
        } elseif ($x >= ($size - $radius) && $y >= ($size - $radius)) {
            $inside = ((($x - ($size - $radius)) ** 2 + ($y - ($size - $radius)) ** 2) <= $radius ** 2);
        }

        if ($inside) {
            imagesetpixel($img, $x, $y, $col);
        }
    }
}

// Render "TX" text in center using Arial Black or fallback font
$fontFile = 'C:\\Windows\\Fonts\\ariblk.ttf'; // Arial Black
if (!file_exists($fontFile)) {
    $fontFile = 'C:\\Windows\\Fonts\\arialbd.ttf'; // Arial Bold
}

if (file_exists($fontFile)) {
    $fontSize = 90;
    $bbox = imagettfbbox($fontSize, 0, $fontFile, "TX");
    $textWidth = abs($bbox[4] - $bbox[0]);
    $textHeight = abs($bbox[5] - $bbox[1]);
    $x = (int)(($size - $textWidth) / 2);
    $y = (int)(($size + $textHeight) / 2) - 10;

    imagettftext($img, $fontSize, 0, $x, $y, $black, $fontFile, "TX");
} else {
    // Basic text fallback
    $font = 5;
    $x = (int)(($size - imagefontwidth($font) * 2) / 2);
    $y = (int)(($size - imagefontheight($font)) / 2);
    imagestring($img, $font, $x, $y, "TX", $black);
}

// Save PNG
$pngPath = __DIR__ . '/../assets/img/logo.png';
imagepng($img, $pngPath);

// Save ICO (Windows Icon binary format wrapper for PNG)
$icoPath = __DIR__ . '/../assets/img/logo.ico';
$pngData = file_get_contents($pngPath);
$pngLen = strlen($pngData);

// 6-byte ICONDIR header + 16-byte ICONDIRENTRY header + PNG payload
$icoHeader = pack('vvv', 0, 1, 1); // Reserved (0), Type (1=ICO), Count (1)
$icoEntry  = pack('CCCCvvVV', 0, 0, 0, 0, 1, 32, $pngLen, 22); // 0=256px, 0=256px, colors, res, planes, bpp, size, offset

file_put_contents($icoPath, $icoHeader . $icoEntry . $pngData);

imagedestroy($img);
echo "Generated logo.png and logo.ico successfully!\n";
