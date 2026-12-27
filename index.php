<?php
require __DIR__ . '/inc/lib.php';
$u = me(); $on = setting('premium_on') === '1'; $free = (int)setting('free_limit'); $per = ['day' => 'প্রতিদিন ', 'month' => 'প্রতি মাসে '][setting('free_period')] ?? '';
$plans = $on ? rows('SELECT * FROM plans WHERE active = 1 ORDER BY sort, price') : []; $T = array_filter(templates(), fn($id) => tpl_rule($id) !== 'off', ARRAY_FILTER_USE_KEY);
$pick = array_values(array_intersect(['fade', 'tvbar', 'dark', 'seal', 'panel', 'feature'], array_keys($T))); $join = $u ? 'card.php' : (setting('signup') === '1' ? 'register.php' : 'login.php');
$freeText = !$on ? 'অ্যাকাউন্ট খুললে সব কার্ড ফ্রি' : ($free ? 'ফ্রি অ্যাকাউন্টে ' . $per . bn($free) . 'টি কার্ড' : '');
head(setting('site_name') . ': বাংলা নিউজ ফটোকার্ড বানান', ['home'], 'শিরোনাম, ছবি আর লোগো দিন, ফেসবুকের জন্য নিউজ ফটোকার্ড তৈরি করে নামিয়ে নিন।'); ?>
<body><?php site_header('home') ?>
<main>
<section class="wrap hero"><div><h1>খবরের ফটোকার্ড বানান নিজেই</h1><p>শিরোনাম, ছবি আর লোগো দিন। আপনার প্রতিষ্ঠানের রঙে ফেসবুকের জন্য কার্ড তৈরি হয়ে যাবে।</p>
<div class="cta"><a class="go" href="card.php">কার্ড বানান</a><a class="ghost" href="#templates">টেমপ্লেট দেখুন</a></div><?php if ($freeText && !$u): ?><p style="margin:18px 0 0;font-size:17px"><?= e($freeText) ?>।</p><?php endif ?></div>
<div class="fan" role="img" aria-label="তৈরি ফটোকার্ডের তিনটি নমুনা"><?php foreach (array_slice($pick, 0, 3) as $i => $id): ?><canvas data-t="<?= e($id) ?>" data-n="<?= $i ?>" data-c="<?= [0, 1, 2][$i] ?>"<?= $i ? '' : ' data-h="1350"' ?> width="600" height="<?= $i ? 600 : 750 ?>"></canvas><?php endforeach ?></div></section>

<section class="tint"><div class="wrap sec"><h2>যেভাবে কাজ করে</h2><ol class="steps"><li><b>টেমপ্লেট বাছুন</b><span>খবর, উক্তি, ব্রেকিং বা ফিচার, যেটি মানায়।</span></li><li><b>খবর বসান</b><span>শিরোনাম ও ছবি দিন। লেখার মাপ নিজে থেকেই ঠিক হয়।</span></li><li><b>নামিয়ে পোস্ট করুন</b><span>PNG বা JPG নিন, পোস্ট ও স্টোরির আলাদা মাপে।</span></li></ol></div></section>

<section class="wrap sec" id="templates"><h2>টেমপ্লেট</h2><p class="sub">পছন্দেরটিতে চাপ দিলে সরাসরি সেটি দিয়ে কার্ড বানানো শুরু হবে। ছবি ও খবরগুলো নমুনা।</p>
<div class="gal"><?php foreach ($T as $id => $n): ?><a href="card.php?tpl=<?= e($id) ?>"><canvas data-t="<?= e($id) ?>" width="600" height="600" aria-hidden="true"></canvas><?= e($n) ?><?php if ($on && tpl_rule($id) === 'premium'): ?><small>প্রিমিয়াম</small><?php endif ?></a><?php endforeach ?></div></section>

<section class="tint"><div class="wrap sec"><h2>সংবাদকর্মীদের কাজের কথা ভেবে</h2><dl class="feat">
<div><dt>প্রতিষ্ঠানের তথ্য একবারই দিন</dt><dd>লোগো, রং, ওয়েবসাইট ও সোশ্যাল মিডিয়ার নাম অ্যাকাউন্টে জমা থাকে।</dd></div>
<div><dt>পরিষ্কার বাংলা লেখা</dt><dd>যুক্তাক্ষর ঠিক থাকে, দরকারি শব্দ আলাদা রঙে তুলে ধরা যায়।</dd></div>
<div><dt>আসল খবর যাচাইয়ের QR</dt><dd>খবরের লিংক দিলে কার্ডে QR কোড বসে, পাঠক স্ক্যান করে মূল খবর পড়তে পারেন।</dd></div>
<div><dt>আগের কার্ড আবার খুলুন</dt><dd>নামানো কার্ডের লেখা ও নকশা জমা থাকে, পরে বদলে আবার নামানো যায়।</dd></div></dl></div></section>

<section class="wrap sec" id="price"><h2>দাম</h2><p class="sub"><?= $on ? 'আগে ফ্রিতে দেখে নিন, দরকার হলে প্যাকেজ নিন।' : 'এখন সবার জন্য ফ্রি।' ?></p><div class="prices">
<article><h3>ফ্রি</h3><div class="amt">৳০</div><p><?= $on ? $per . bn($free) . 'টি কার্ড' : 'যত খুশি কার্ড' ?></p><a class="ghost go" style="background:#fff;color:var(--ink)" href="<?= $join ?>"><?= $u ? 'কার্ড বানান' : 'শুরু করুন' ?></a></article>
<?php foreach ($plans as $p): ?><article><h3><?= e($p['name']) ?></h3><div class="amt"><?= taka($p['price']) ?></div><p><?= bn($p['days']) ?> দিন, <?= $p['cards'] ? num($p['cards']) . 'টি কার্ড' : 'কার্ডের সীমা নেই' ?><?= $p['info'] && $p['cards'] ? '<br>' . e($p['info']) : '' ?></p><a class="go" href="<?= $u ? 'account.php' : $join ?>">এই প্যাকেজ নিন</a></article><?php endforeach ?></div></section>

<section class="wrap sec faq" id="faq" style="padding-top:0"><h2>প্রশ্নোত্তর</h2>
<details><summary>মোবাইলে কার্ড বানানো যাবে?</summary><p>হ্যাঁ। ফোনের ব্রাউজারেই পুরো কাজ করা যায়, আলাদা অ্যাপ লাগে না।</p></details>
<details><summary>নিজের লোগো ও রং ব্যবহার করা যাবে?</summary><p>যাবে। একবার দিলে অ্যাকাউন্টে জমা থাকে, পরের কার্ডে নিজে থেকেই আসে।</p></details>
<?php if ($on): ?><details><summary>কোনটিকে নতুন কার্ড ধরা হয়?</summary><p>একই শিরোনামের কার্ড ২৪ ঘণ্টার মধ্যে অন্য মাপে বা অন্য টেমপ্লেটে নামালে নতুন করে গোনা হয় না।</p></details>
<?php if ($plans && pay_methods()): ?><details><summary>টাকা কীভাবে দেব?</summary><p><?= e(implode(', ', array_keys(pay_methods()))) ?> দিয়ে টাকা পাঠিয়ে অ্যাকাউন্ট পেজে লেনদেন নম্বর (TrxID) দিন। যাচাই হলে প্যাকেজ চালু হয়।</p></details><?php endif; endif ?>
<details><summary>আমার ছবি কি আপনাদের কাছে থাকে?</summary><p>না। খবরের ছবি আপনার ডিভাইসেই থাকে। লোগো ও কার্ডের লেখা অ্যাকাউন্টে জমা থাকে।</p></details>
<details><summary>অন্য সংবাদমাধ্যমের নামে কার্ড বানানো যাবে?</summary><p>না। শুধু নিজের প্রতিষ্ঠানের নাম ও লোগো ব্যবহার করুন। অন্যের নামে কার্ড বানালে অ্যাকাউন্ট বন্ধ হতে পারে।</p></details></section>
</main><?php site_footer() ?>
<?php foreach (['engine', 'templates', 'templates-fb', 'samples', 'home'] as $j): ?><script src="<?= v("js/$j.js") ?>"></script><?php endforeach ?></body></html>
