<?php require __DIR__ . '/inc/lib.php'; $u = me(); $in = ['name' => $u['name'] ?? '', 'contact' => $u['login'] ?? '', 'body' => '']; $sent = false; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  need_csrf(); $in = ['name' => post('name', 80), 'contact' => post('contact', 120), 'body' => post('body', 2000)];
  if (post('website') !== '') $sent = true; // মানুষ এই লুকানো ঘর পূরণ করে না
  elseif ($in['name'] === '' || mb_strlen($in['contact']) < 5) $err = 'নাম আর মোবাইল নম্বর বা ইমেইল দিন, যাতে উত্তর দেওয়া যায়।';
  elseif (mb_strlen($in['body']) < 10) $err = 'কী বিষয়ে জানতে চান, আরেকটু বিস্তারিত লিখুন।';
  elseif (tried('message', ip(), 86400) >= 10) $err = 'আজ অনেক বার্তা পাঠানো হয়েছে। কাল আবার চেষ্টা করুন।';
  else { need_messages(); q('INSERT INTO messages (user_id, name, contact, body, created_at) VALUES (?, ?, ?, ?, ?)', [$u['id'] ?? null, $in['name'], $in['contact'], $in['body'], now()]); attempt('message', ip()); $sent = true; }
}
open_page('যোগাযোগ', 'প্রশ্ন, পরামর্শ বা সমস্যা লিখে পাঠান। উত্তর যাবে আপনার দেওয়া নম্বর বা ইমেইলে।', 'contact'); ?>
<section class="wrap sec talk" style="padding-top:0"><?php if ($sent): ?><div class="sent" role="status"><h2>বার্তা পেয়েছি</h2><p>ধন্যবাদ। দেখে আপনার সঙ্গে যোগাযোগ করা হবে।</p><a class="ghost" href="index.php">হোমপেজে ফিরুন</a></div><?php else: ?>
<form method="post"><?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif; echo csrf_field() ?><label for="name">নাম</label><input id="name" name="name" required maxlength="80" autocomplete="name" value="<?= e($in['name']) ?>"><label for="contact">মোবাইল নম্বর বা ইমেইল</label><input id="contact" name="contact" required maxlength="120" value="<?= e($in['contact']) ?>"><div class="trap" aria-hidden="true"><label for="website">এই ঘর খালি রাখুন</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div><label for="body">বার্তা</label><textarea id="body" name="body" rows="6" required maxlength="2000"><?= e($in['body']) ?></textarea><button class="go">বার্তা পাঠান</button></form><?php endif ?>
<aside><?php if (setting('contact')): ?><h2>সরাসরি</h2><p><?= e(setting('contact')) ?></p><?php endif ?><h2>লেখার আগে দেখে নিন</h2><p><a href="help.php">কার্ড বানানোর সাহায্য</a><br><a href="help.php#faq">প্রশ্নোত্তর</a><br><a href="pricing.php">দাম ও পেমেন্ট</a></p></aside></section>
<?php close_page();
