<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hindari karakter yang mirip (I, O, 0, 1) agar tetap mudah dibaca saat terdistorsi
$karakter = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$panjang  = 5;
$kode     = '';
for ($i = 0; $i < $panjang; $i++) {
    $kode .= $karakter[random_int(0, strlen($karakter) - 1)];
}

$_SESSION['captcha_register'] = $kode;

header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$width  = 160;
$height = 46;
$warna_huruf = ['#8c2f07', '#a63b0b', '#c84b11', '#5c2008', '#9a3412'];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<svg xmlns="http://www.w3.org/2000/svg" width="<?= $width; ?>" height="<?= $height; ?>" viewBox="0 0 <?= $width; ?> <?= $height; ?>">
    <defs>
        <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#fce8dc"/>
            <stop offset="100%" stop-color="#fff5ee"/>
        </linearGradient>
    </defs>

    <rect width="<?= $width; ?>" height="<?= $height; ?>" rx="6" fill="url(#bgGrad)"/>

    <?php
    // Garis lengkung pengganggu di latar belakang
    for ($i = 0; $i < 4; $i++) {
        $x1 = random_int(0, 25);
        $y1 = random_int(5, $height - 5);
        $cx = random_int(45, $width - 45);
        $cy = random_int(2, $height - 2);
        $x2 = random_int($width - 25, $width);
        $y2 = random_int(5, $height - 5);
        $op = number_format(random_int(25, 50) / 100, 2);
        $sw = number_format(random_int(10, 18) / 10, 1);
        echo '<path d="M ' . $x1 . ' ' . $y1 . ' Q ' . $cx . ' ' . $cy . ' ' . $x2 . ' ' . $y2 . '" fill="none" stroke="#c84b11" stroke-width="' . $sw . '" opacity="' . $op . '"/>' . "\n";
    }

    // Titik noise acak
    for ($i = 0; $i < 35; $i++) {
        $dx = random_int(4, $width - 4);
        $dy = random_int(4, $height - 4);
        $r  = number_format(random_int(8, 18) / 10, 1);
        $op = number_format(random_int(20, 55) / 100, 2);
        echo '<circle cx="' . $dx . '" cy="' . $dy . '" r="' . $r . '" fill="#a63b0b" opacity="' . $op . '"/>' . "\n";
    }

    // Render setiap karakter dengan posisi, rotasi, ukuran, dan warna acak
    $start_x = 18;
    $step_x  = 27;
    for ($i = 0; $i < $panjang; $i++) {
        $ch    = htmlspecialchars($kode[$i], ENT_XML1, 'UTF-8');
        $x     = $start_x + ($i * $step_x) + random_int(-3, 3);
        $y     = random_int(28, 35);
        $angle = random_int(-20, 20);
        $size  = random_int(21, 25);
        $color = $warna_huruf[random_int(0, count($warna_huruf) - 1)];
        echo '<text x="' . $x . '" y="' . $y . '" fill="' . $color . '" font-family="Consolas, \'Courier New\', monospace" font-size="' . $size . '" font-weight="700" transform="rotate(' . $angle . ' ' . $x . ' ' . ($y - 8) . ')">' . $ch . '</text>' . "\n";
    }

    // Garis tipis melintang di atas teks
    for ($i = 0; $i < 2; $i++) {
        $lx1 = random_int(0, 30);
        $ly1 = random_int(8, $height - 8);
        $lx2 = random_int($width - 30, $width);
        $ly2 = random_int(8, $height - 8);
        echo '<line x1="' . $lx1 . '" y1="' . $ly1 . '" x2="' . $lx2 . '" y2="' . $ly2 . '" stroke="#7c2d12" stroke-width="1" opacity="0.35"/>' . "\n";
    }
    ?>
</svg>
