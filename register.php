<?php
require __DIR__ . '/inc/lib.php';
if (me()) go('card.php');
$name = $login = ''; $open = setting('signup') === '1';
if ($open && $_SERVER['REQUEST_METHOD'] === 'POST') {
  need_csrf(); $name = post('name', 80); $login = post('login', 120); $id = clean_login($login); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : ''; $cap = (int)setting('signup_per_ip');
  if ($name === '') flash('আপনার নাম দিন।', true);
  elseif (!$id) flash('ঠিক ইমেইল বা ১১ সংখ্যার মোবাইল নম্বর দিন।', true);
  elseif (mb_strlen($pass) < 8) flash('পাসওয়ার্ড অন্তত ৮ অক্ষরের দিন।', true);
  elseif ($cap && tried('signup', ip(), 86400) >= $cap) flash('এই ইন্টারনেট সংযোগ থেকে আজ আর নতুন অ্যাকাউন্ট খোলা যাবে না।', true);
  else try {
    q('INSERT INTO users (name, login, pass, created_at) VALUES (?, ?, ?, ?)', [$name, $id, password_hash($pass, PASSWORD_DEFAULT), now()]);
    attempt('signup', ip()); $u = row('SELECT * FROM users WHERE login = ?', [$id]); sign_in($u); go(after_login($u));
  } catch (PDOException $e) { if ($e->getCode() !== '23000') throw $e; flash('এই নম্বর বা ইমেইলে অ্যাকাউন্ট আছে। লগইন করুন।', true); }
}
page_top('ফ্রি অ্যাকাউন্ট খুলুন');
if (!$open): ?><p>এখন নতুন অ্যাকাউন্ট খোলা বন্ধ আছে।</p><?php else:
$n = (int)setting('free_limit'); if (setting('premium_on') === '1' && $n): ?><p class="lead"><?= ['day' => 'প্রতিদিন ', 'month' => 'প্রতি মাসে '][setting('free_period')] ?? '' ?><?= bn($n) ?>টি কার্ড ফ্রি।</p><?php endif ?>
<form method="post" class="slim"><?= csrf_field() ?>
<label for="name">নাম</label><input id="name" name="name" required maxlength="80" autocomplete="name" value="<?= e($name) ?>">
<label for="login">মোবাইল নম্বর বা ইমেইল</label><input id="login" name="login" required maxlength="120" autocomplete="username" value="<?= e($login) ?>">
<label for="pass">পাসওয়ার্ড (অন্তত ৮ অক্ষর)</label><input id="pass" name="pass" type="password" required minlength="8" autocomplete="new-password">
<button class="main">অ্যাকাউন্ট খুলুন</button></form><p>আগেই অ্যাকাউন্ট আছে? <a href="login.php">লগইন</a></p>
<?php endif; page_end();
