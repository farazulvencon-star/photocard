<?php
require __DIR__ . '/inc/lib.php';
if (me()) go(me()['role'] === 'admin' ? 'admin/' : 'card.php');
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  need_csrf(); $login = post('login', 120); $id = clean_login($login) ?? mb_strtolower($login); $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
  // একজন বারবার ভুল করলে শুধু তার সংযোগ আটকায়, আসল মালিক নয়
  if (tried('login', $id . '|' . ip(), 900) >= 8 || tried('loginall', $id, 900) >= 100 || tried('loginip', ip(), 900) >= 60) flash('অনেকবার ভুল হয়েছে। ১৫ মিনিট পর চেষ্টা করুন।', true);
  else {
    $u = row('SELECT * FROM users WHERE login = ?', [$id]);
    $ok = password_verify($pass, $u['pass'] ?? '$2y$10$QBKzd0xUzjGa4grTv51di.4jcgF1negXpVh7BXWI/mQmqCbnnU8KC');
    if ($u && $ok && $u['status'] === 'active') { sign_in($u); go($u['role'] === 'admin' ? 'admin/' : 'card.php'); }
    if ($u && $ok) flash('এই অ্যাকাউন্ট বন্ধ আছে।' . (setting('contact') ? ' যোগাযোগ: ' . setting('contact') : ''), true);
    else { attempt('login', $id . '|' . ip()); attempt('loginall', $id); attempt('loginip', ip()); flash('নম্বর/ইমেইল বা পাসওয়ার্ড মেলেনি।', true); }
  }
}
page_top('লগইন', '', 'login'); ?>
<form method="post" class="slim"><?= csrf_field() ?>
<label for="login">মোবাইল নম্বর বা ইমেইল</label><input id="login" name="login" required autocomplete="username" value="<?= e($login) ?>">
<label for="pass">পাসওয়ার্ড</label><input id="pass" name="pass" type="password" required autocomplete="current-password">
<button class="main">লগইন</button></form>
<?php if (setting('signup') === '1'): ?><p>অ্যাকাউন্ট নেই? <a href="register.php">ফ্রি অ্যাকাউন্ট খুলুন</a></p><?php endif ?>
<p class="note">পাসওয়ার্ড ভুলে গেলে<?= setting('contact') ? ' যোগাযোগ করুন: ' . e(setting('contact')) : ' সাইটের অ্যাডমিনকে জানান' ?>।</p>
<?php page_end();
