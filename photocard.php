<?php
require __DIR__ . '/inc/lib.php';
$u = me(); $on = is_on(); $T = live_templates();
$pick = array_values(array_intersect(['fade', 'tvbar', 'dark', 'seal', 'panel', 'feature'], array_keys($T))); $freeText = $on ? ((int)setting('free_limit') ? 'ফ্রি অ্যাকাউন্টে ' . free_text() : '') : 'অ্যাকাউন্ট খুললে সব কার্ড ফ্রি';
head('বাংলা নিউজ ফটোকার্ড বানান | ' . setting('site_name'), ['home'], 'শিরোনাম, ছবি আর লোগো দিন, ফেসবুকের জন্য নিউজ ফটোকার্ড তৈরি করে নামিয়ে নিন।'); ?>
<body class="home"><?php site_header('photocard') ?>
<main>
<section class="wrap hero"><div><h1>খবরের ফটোকার্ড বানান নিজেই</h1><p>শিরোনাম, ছবি আর লোগো দিন। আপনার প্রতিষ্ঠানের রঙে ফেসবুকের জন্য কার্ড তৈরি হয়ে যাবে।</p>
<div class="cta"><a class="go" href="card.php">কার্ড বানান</a><a class="ghost" href="#templates">টেমপ্লেট দেখুন</a></div><?php if ($freeText && !$u): ?><p style="margin:18px 0 0;font-size:17px"><?= e($freeText) ?>।</p><?php endif ?></div>
<div class="fan" role="img" aria-label="তৈরি ফটোকার্ডের তিনটি নমুনা"><?php foreach (array_slice($pick, 0, 3) as $i => $id): ?><canvas data-t="<?= e($id) ?>" data-n="<?= $i ?>" data-c="<?= [0, 1, 2][$i] ?>"<?= $i ? '' : ' data-h="1350"' ?> width="600" height="<?= $i ? 600 : 750 ?>"></canvas><?php endforeach ?></div></section>

<?php $cats = count(array_unique(array_intersect_key(template_cats(), $T))); $free = (int)setting('free_limit'); ?>
<section class="wrap" aria-label="এক নজরে"><div class="nums"><div><b><?= bn(count($T)) ?></b><span>টেমপ্লেট</span></div><div><b><?= bn($cats) ?></b><span>বিভাগ</span></div><div><b>৩</b><span>মাপ: পোস্ট, পোর্ট্রেট, স্টোরি</span></div><?php if ($on && $free): ?><div><b><?= num($free) ?></b><span><?= ['day' => 'ফ্রি কার্ড, প্রতিদিন', 'month' => 'ফ্রি কার্ড, প্রতি মাসে'][setting('free_period')] ?? 'ফ্রি কার্ড' ?></span></div><?php endif ?></div></section>

<section class="tint"><div class="wrap sec"><h2>যেভাবে কাজ করে</h2><ol class="steps"><li><b>টেমপ্লেট বাছুন</b><span>খবর, উক্তি, ব্রেকিং বা ফিচার, যেটি মানায়।</span></li><li><b>খবর বসান</b><span>শিরোনাম ও ছবি দিন। লেখার মাপ নিজে থেকেই ঠিক হয়।</span></li><li><b>নামিয়ে পোস্ট করুন</b><span>PNG বা JPG নিন, পোস্ট ও স্টোরির আলাদা মাপে।</span></li></ol></div></section>

<section class="wrap sec" id="templates"><h2>টেমপ্লেট</h2><p class="sub">পছন্দেরটিতে চাপ দিলে সেটি দিয়েই কার্ড বানানো শুরু হবে। ছবি ও খবরগুলো নমুনা।</p><?php gallery(8) ?><?php if (count($T) > 8): ?><p class="more"><a class="ghost" href="templates.php">সব <?= bn(count($T)) ?>টি টেমপ্লেট দেখুন</a></p><?php endif ?></section>

<section class="tint"><div class="wrap sec"><h2>সংবাদকর্মীদের কাজের কথা ভেবে</h2><dl class="feat">
<div><dt>প্রতিষ্ঠানের তথ্য একবারই দিন</dt><dd>লোগো, রং, ওয়েবসাইট ও সোশ্যাল মিডিয়ার নাম অ্যাকাউন্টে জমা থাকে।</dd></div>
<div><dt>পরিষ্কার বাংলা লেখা</dt><dd>যুক্তাক্ষর ঠিক থাকে, দরকারি শব্দ আলাদা রঙে তুলে ধরা যায়।</dd></div>
<div><dt>আসল খবর যাচাইয়ের QR</dt><dd>খবরের লিংক দিলে কার্ডে QR কোড বসে, পাঠক স্ক্যান করে মূল খবর পড়তে পারেন।</dd></div>
<div><dt>আগের কার্ড আবার খুলুন</dt><dd>নামানো কার্ডের লেখা ও নকশা জমা থাকে, পরে বদলে আবার নামানো যায়।</dd></div></dl></div></section>

<section class="wrap sec" id="price"><h2>দাম</h2><p class="sub"><?= $on ? 'আগে ফ্রিতে দেখে নিন, দরকার হলে প্যাকেজ নিন।' : 'এখন সবার জন্য ফ্রি।' ?></p><?php prices() ?></section>
<section class="wrap sec" id="faq" style="padding-top:0"><h2>প্রশ্নোত্তর</h2><?php faqs(['mobile', 'logo', 'photo', 'others']) ?><p style="margin-top:22px"><a href="help.php#faq">আরও প্রশ্নের উত্তর</a></p></section>
<?php cta_band(); echo '</main>'; site_footer(); card_scripts(); ?>
<script src="<?= v('js/motion.js') ?>"></script>
</body></html>

