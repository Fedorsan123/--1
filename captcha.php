<?php
session_start();

if (!extension_loaded('gd')) {
  header('Content-Type: text/plain; charset=utf-8');
  http_response_code(500);
  echo "Ошибка: расширение GD отключено.";
  exit;
}

$code = $_SESSION['captcha_code'] ?? '';
if ($code === '') { $code = 'ERROR'; }
session_write_close();

//настройки
$margin    = 12;
$stepNom   = 40;
$stepMin   = 28;
$glyphPad  = 6;
$angleMax  = 8;
$sizeMin   = 20;
$sizeMax   = 28;
$yJitter   = 6;

//фон
$bgPath = __DIR__ . DIRECTORY_SEPARATOR . 'noise.jpg';
$srcBg  = @imagecreatefromjpeg($bgPath);
$srcW   = $srcBg ? imagesx($srcBg) : 0;
$srcH   = $srcBg ? imagesy($srcBg) : 0;

//шрифт
$fontCandidates = [
  'C:\\Windows\\Fonts\\arial.ttf',
  'C:\\Windows\\Fonts\\tahoma.ttf',
  '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
  '/usr/share/fonts/truetype/freefont/FreeSans.ttf',
];
$fontFile = null; foreach ($fontCandidates as $f) if (is_readable($f)) { $fontFile = $f; break; }

//предрасчёт параметров
$chars = preg_split('//u', $code, -1, PREG_SPLIT_NO_EMPTY);
$params = [];
$cursorX = 0;

$extXmin = 0; $extXmax = 0; $extYmin = 0; $extYmax = 0;
$first = true;

foreach ($chars as $ch) {
  //случайные параметры символа
  $size  = random_int($sizeMin, $sizeMax);
  $angle = random_int(-$angleMax, $angleMax);
  $dy    = random_int(-$yJitter, $yJitter);

  if ($fontFile && function_exists('imagettfbbox')) {
    $bb = imagettfbbox($size, $angle, $fontFile, $ch);
    $minX = min($bb[0], $bb[2], $bb[4], $bb[6]);
    $maxX = max($bb[0], $bb[2], $bb[4], $bb[6]);
    $minY = min($bb[1], $bb[3], $bb[5], $bb[7]);
    $maxY = max($bb[1], $bb[3], $bb[5], $bb[7]);
    $glyphW = $maxX - $minX;
  } else {
    $minX = 0; $maxX = 9; $minY = -8; $maxY = 8; $glyphW = 9;
  }

  $advance = max($stepNom, $glyphW + $glyphPad, $stepMin);

  $chXmin = $cursorX + $minX;
  $chXmax = $cursorX + $maxX;
  $chYmin = $dy + $minY;
  $chYmax = $dy + $maxY;

  if ($first) {
    $extXmin = $chXmin; $extXmax = $chXmax;
    $extYmin = $chYmin; $extYmax = $chYmax;
    $first = false;
  } else {
    $extXmin = min($extXmin, $chXmin);
    $extXmax = max($extXmax, $chXmax);
    $extYmin = min($extYmin, $chYmin);
    $extYmax = max($extYmax, $chYmax);
  }

  $params[] = [
    'ch' => $ch,
    'size' => $size,
    'angle' => $angle,
    'dx' => $cursorX,
    'dy' => $dy,
  ];

  $cursorX += $advance;
}

$width  = (int)ceil(($extXmax - $extXmin) + 2*$margin);
$height = (int)ceil(max(90, $srcH, ($extYmax - $extYmin) + 2*$margin));

$offsetX = (int)floor($margin - $extXmin);
$offsetY = (int)floor($margin - $extYmin);

$im = imagecreatetruecolor($width, $height);
if ($srcBg) {
  for ($y = 0; $y < $height; $y += $srcH) {
    for ($x = 0; $x < $width; $x += $srcW) {
      imagecopy($im, $srcBg, $x, $y, 0, 0, $srcW, $srcH);
    }
  }
  imagedestroy($srcBg);
} else {
  $bg = imagecolorallocate($im, 245, 247, 251);
  imagefilledrectangle($im, 0, 0, $width, $height, $bg);
}

$textColor = imagecolorallocate($im, 20, 20, 20);

foreach ($params as $p) {
  $x = $offsetX + $p['dx'];
  $y = $offsetY + $p['dy'];
  if ($fontFile && function_exists('imagettftext')) {
    imagettftext($im, $p['size'], $p['angle'], $x, $y, $textColor, $fontFile, $p['ch']);
  } else {
    imagestring($im, 5, $x, (int)($y - 8), $p['ch'], $textColor);
  }
}

for ($i = 0; $i < 10; $i++) {
  $col = imagecolorallocatealpha($im, random_int(0,255), random_int(0,255), random_int(0,255), 100);
  imageline($im, random_int(0,$width), random_int(0,$height),
                 random_int(0,$width), random_int(0,$height), $col);
}

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
imagepng($im);
imagedestroy($im);
