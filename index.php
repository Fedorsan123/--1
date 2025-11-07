<?php
session_start();

function gen_code(int $min=5, int $max=6): string {
  // латиница без 0/O и 1/I + цифры 2-9
  $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  $len = random_int($min, $max);
  $s = '';
  for ($i=0; $i<$len; $i++) $s .= $abc[random_int(0, strlen($abc)-1)];
  return $s;
}

// Нормализация ввода: пробелы→убрать, кириллицу-дублёры→латиница, в ВЕРХНИЙ регистр
function normalize_code(string $s): string {
  $s = trim($s);
  $s = preg_replace('/\s+/u', '', $s);
  $map = [
    'А'=>'A','В'=>'B','С'=>'C','Е'=>'E','Н'=>'H','К'=>'K','М'=>'M','О'=>'O','Р'=>'P','Т'=>'T','Х'=>'X','У'=>'Y',
    'а'=>'A','в'=>'B','с'=>'C','е'=>'E','н'=>'H','к'=>'K','м'=>'M','о'=>'O','р'=>'P','т'=>'T','х'=>'X','у'=>'Y',
  ];
  $s = strtr($s, $map);
  return strtoupper($s);
}

$feedback = null;
$debugPayload = null; // <<< для вывода в консоль

// первый заход или ручное обновление
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  if (empty($_SESSION['captcha_code']) || isset($_GET['regen'])) {
    $_SESSION['captcha_code'] = gen_code();
  }
} else {
  // Сравнение (без смены кода на неуспехе)
  $user_raw = $_POST['captcha'] ?? '';
  $user     = normalize_code($user_raw);
  $expected_raw = $_SESSION['captcha_code'] ?? '';
  $expected     = normalize_code($expected_raw);

  $ok = ($expected !== '') && hash_equals($expected, $user);

  $feedback = $ok ? '✅ Корректно! Вы человек 😎'
                  : '❌ Некорректно, попробуйте ещё раз.';

  // Для отладки в консоль (выведем ТОЛЬКО при неверном вводе + ?debug=1)
  if (!$ok) {
    $debugPayload = [
      'user_raw'             => $user_raw,
      'user_normalized'      => $user,
      'expected_raw'         => $expected_raw,
      'expected_normalized'  => $expected,
    ];
  }

  // Новый код генерируем только при успехе
  if ($ok) {
    $_SESSION['captcha_code'] = gen_code();
  }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Контроль знаний — CAPTCHA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;max-width:720px;margin:40px auto;padding:0 16px;line-height:1.6}
    .card{border:1px solid #ddd;border-radius:12px;padding:20px}
    .row{display:flex;gap:16px;align-items:center;flex-wrap:wrap}
    .btn{cursor:pointer;padding:10px 16px;border-radius:10px;border:1px solid #ccc;background:#f8f8f8}
    .btn:hover{background:#f0f0f0}
    .inp{padding:10px 12px;border-radius:10px;border:1px solid #ccc;width:260px}
    .img{display:block;border:1px solid #e5e5e5;border-radius:10px}
    .msg{margin-top:12px;font-weight:600}
    small{color:#666}
  </style>
</head>
<body>
  <h1>Контроль знаний (PHP CAPTCHA)</h1>
  <div class="card">
    <p><strong>Введите символы с изображения</strong> и отправьте форму.</p>

    <div class="row" style="margin:10px 0 14px;">
      <img id="capimg" class="img" src="captcha.php?ts=<?=rawurlencode(microtime(true))?>" alt="CAPTCHA">
      <button class="btn" type="button" onclick="location.search='?regen=1'">Обновить картинку</button>
    </div>

    <form method="post" class="row" action="">
      <input class="inp" name="captcha" placeholder="Символы с картинки" autocomplete="off" required>
      <button class="btn" type="submit">Проверить</button>
    </form>

    <?php if ($feedback !== null): ?>
      <div class="msg" role="status"><?=htmlspecialchars($feedback, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');?></div>
    <?php endif; ?>

    <?php if ($debugPayload && isset($_GET['debug'])): ?>
      <!-- !!! ВРЕМЕННАЯ ОТЛАДКА: печать в консоль браузера -->
      <script>
        console.groupCollapsed('CAPTCHA DEBUG');
        console.warn('Неверный ввод. Сравнение (raw/normalized):');
        console.log('user_raw:', <?=json_encode($debugPayload['user_raw'], JSON_UNESCAPED_UNICODE)?>);
        console.log('user_normalized:', <?=json_encode($debugPayload['user_normalized'], JSON_UNESCAPED_UNICODE)?>);
        console.log('expected_raw:', <?=json_encode($debugPayload['expected_raw'], JSON_UNESCAPED_UNICODE)?>);
        console.log('expected_normalized:', <?=json_encode($debugPayload['expected_normalized'], JSON_UNESCAPED_UNICODE)?>);
        console.groupEnd();
      </script>
    <?php endif; ?>
  </div>
</body>
</html>
