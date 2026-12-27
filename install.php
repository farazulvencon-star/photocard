<?php
/* প্রথমবারের সেটআপ: ডেটাবেজের সংযোগ ও প্রথম অ্যাডমিন। একজন অ্যাডমিন তৈরি হলে এই পেজ আর চলে না। */
declare(strict_types=1);
date_default_timezone_set('Asia/Dhaka'); mb_internal_encoding('UTF-8'); ini_set('display_errors', '0');
$places = require __DIR__ . '/inc/where.php'; $cfg = ''; $err = ''; $manual = ''; foreach ($places as $f) if (@is_file($f)) { $cfg = $f; break; } $have = $cfg !== '';
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); $in = fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; $raw = fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
$connect = fn(array $c) => new PDO("mysql:host={$c['host']};dbname={$c['db']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$ready = fn(PDO $p) => (bool)$p->query("SHOW TABLES LIKE 'users'")->fetchColumn();
$admins = fn(PDO $p) => $ready($p) && $p->query("SELECT 1 FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
if (PHP_VERSION_ID < 70400) $err = 'PHP ৭.৪ বা তার নতুন সংস্করণ লাগবে। হোস্টিং প্যানেলের PHP Configuration থেকে বদলান।';
elseif (!extension_loaded('pdo_mysql') || !extension_loaded('mbstring')) $err = 'PHP-র pdo_mysql ও mbstring চালু করতে হবে। হোস্টিং প্যানেলের PHP Configuration থেকে চালু করুন।';
else try {
  $c = $have ? require $cfg : null; $p = $c ? $connect($c) : null;
  if ($p && $admins($p)) { http_response_code(403); exit('সেটআপ আগেই হয়ে গেছে। এই install.php ফাইলটি মুছে দিন।'); }
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = mb_strtolower($in('login'));
    if (!$c) { $c = ['host' => $in('host') ?: 'localhost', 'db' => $in('db'), 'user' => $in('user'), 'pass' => $raw('dbpass')]; $p = $connect($c); }
    $has = $admins($p); // আগের ডেটাবেজ হলে শুধু সংযোগ ফেরে, নতুন অ্যাডমিন লাগে না
    if (!$has && !filter_var($login, FILTER_VALIDATE_EMAIL) && !preg_match('/^01[3-9]\d{8}$/', $login)) $err = 'অ্যাডমিনের ঠিক ইমেইল বা ১১ সংখ্যার মোবাইল নম্বর দিন।';
    elseif (!$has && strlen($raw('pass')) < 10) $err = 'অ্যাডমিনের পাসওয়ার্ড অন্তত ১০ অক্ষরের দিন।';
    else {
      // phpMyAdmin দিয়ে database.sql না তোলা হলে এখান থেকেই টেবিল বানায়
      if (!$ready($p)) foreach (preg_split('/;\s*\n/', (string)preg_replace('/^--.*$/m', '', (string)file_get_contents(__DIR__ . '/database/database.sql'))) as $sql) if (trim($sql) !== '') $p->exec($sql);
      if (!$has) {
        $p->prepare("INSERT INTO users (name, login, pass, role, created_at) VALUES (?, ?, ?, 'admin', ?) ON DUPLICATE KEY UPDATE pass = VALUES(pass), role = 'admin', status = 'active'")->execute([$in('name') ?: 'অ্যাডমিন', $login, password_hash($raw('pass'), PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
      }
      if (!$have) { $src = "<?php\nreturn " . var_export($c, true) . ";\n"; foreach ($places as $f) if (@file_put_contents($f, $src) !== false) { $cfg = $f; break; } if (!$cfg) $manual = $src; else { @chmod($cfg, 0640); if (function_exists('opcache_invalidate')) @opcache_invalidate($cfg, true); } }
      if (!$err && !$manual) { header('Location: login.php'); exit; }
    }
  }
} catch (PDOException $e) { $err = ($have ? 'আগের সংরক্ষিত তথ্য দিয়ে ডেটাবেজে সংযোগ হয়নি।' : 'ডেটাবেজে সংযোগ হয়নি। নাম, ইউজার ও পাসওয়ার্ড মিলিয়ে দেখুন।') . ' (' . $e->getCode() . ')'; error_log($e->getMessage()); }
?><!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>সেটআপ</title><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><link rel="stylesheet" href="css/fonts.css"><link rel="stylesheet" href="css/base.css"><link rel="stylesheet" href="css/account.css"></head><body>
<header class="top"><span class="brand">ফটোকার্ড মেকার</span></header><main class="page narrow"><h1>প্রথমবারের সেটআপ</h1>
<?php if ($err): ?><p class="flash bad" role="alert"><?= $h($err) ?></p><?php endif ?>
<?php if ($manual): ?><p>হোস্টিং ফাইল লিখতে দেয়নি। <b>inc/config.php</b> নামে একটি ফাইল বানিয়ে নিচের লেখাটি বসান, তারপর <a href="login.php">লগইন করুন</a>।</p><textarea rows="9" readonly><?= $h($manual) ?></textarea>
<?php else: ?><form method="post" autocomplete="off">
<?php if (!$have): ?><h2>ডেটাবেজ</h2><p class="note">হোস্টিং প্যানেলে বানানো ডেটাবেজের পুরো নাম ও ইউজার দিন, যেমন u123456789_photocard।</p>
<label for="db">ডেটাবেজের নাম</label><input id="db" name="db" required value="<?= $h($in('db')) ?>">
<label for="user">ডেটাবেজ ইউজার</label><input id="user" name="user" required value="<?= $h($in('user')) ?>">
<label for="dbpass">ডেটাবেজ পাসওয়ার্ড</label><input id="dbpass" name="dbpass" type="password">
<label for="host">হোস্ট</label><input id="host" name="host" value="<?= $h($in('host') ?: 'localhost') ?>"><?php endif ?>
<h2>আপনার অ্যাডমিন অ্যাকাউন্ট</h2><p class="note">আগে একবার সেটআপ করা থাকলে এই তিনটি ঘর খালি রাখুন।</p>
<label for="name">নাম</label><input id="name" name="name" value="<?= $h($in('name')) ?>">
<label for="login">ইমেইল বা মোবাইল নম্বর</label><input id="login" name="login" value="<?= $h($in('login')) ?>">
<label for="pass">পাসওয়ার্ড (অন্তত ১০ অক্ষর)</label><input id="pass" name="pass" type="password" minlength="10" autocomplete="new-password">
<button class="main">সেটআপ শেষ করুন</button></form><?php endif ?></main></body></html>
