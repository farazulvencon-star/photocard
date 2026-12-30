<?php
/* মূল পাতা: সব কাজ টাইল আকারে, বিভাগ ধরে পরপর */
require __DIR__ . '/inc/lib.php';
$u = me(); $on = is_on(); $G = tile_groups(); $T = live_templates(); $D = docs(); $K = tools(); $free = (int)setting('free_limit');
head(setting('site_name') . ': ফটোকার্ড, দোকানের কাগজ, PDF ও ছবির টুল', ['home', 'paper', 'docs', 'tools'], 'নিউজ ফটোকার্ড, আবেদন, চুক্তিপত্র, সিভি, PDF ও ছবির কাজ। ঘর ভরুন, প্রিন্ট বা ডাউনলোড করুন।'); ?>
<body class="home"><?php site_header('home') ?>
<main>
<section class="wrap tasks launch"><h1>কী কাজ করতে চান?</h1><p class="lead">নিচ থেকে কাজটি বাছুন, তথ্য বা ফাইল দিন, তারপর প্রিন্ট বা ডাউনলোড করুন।</p>
<div class="findbar"><input id="find" type="search" placeholder="যেমন: জিডি, KB কমানো, বিজয়" aria-label="কাজ খুঁজুন" autocomplete="off"></div>
<div class="chips" role="group" aria-label="বিভাগ"><button type="button" data-cat-f="" aria-pressed="true">সব</button><?php foreach ($G as $k => [$n]): ?><button type="button" data-cat-f="<?= $k ?>" aria-pressed="false"><?= $n ?></button><?php endforeach ?></div>
<?php foreach ($G as $k => [$n, $x]): ?><section class="g-<?= $k ?>"><h2><?= $n ?></h2><div class="tiles"><?php foreach ($x as [$h, $a, $l, $i, $w]) tile($h, $k, $a, $l, $i, "$w $n") ?></div></section>
<?php endforeach ?><p id="none" hidden>এই নামে কিছু নেই। অন্য নামে খুঁজুন, বা <a href="doc.php?d=abedon">যেকোনো আবেদন</a> নিজের মতো লিখুন।</p></section>

<section class="wrap" aria-label="এক নজরে"><div class="nums"><div><b><?= bn(count($T)) ?></b><span>ফটোকার্ড টেমপ্লেট</span></div><div><b><?= bn(count($D)) ?></b><span>দোকানের কাজ</span></div><div><b><?= bn(count($K)) ?></b><span>PDF, ছবি ও লেখার টুল</span></div><?php if ($on && $free): ?><div><b><?= num($free) ?></b><span><?= ['day' => 'ফ্রি ফটোকার্ড, প্রতিদিন', 'month' => 'ফ্রি ফটোকার্ড, প্রতি মাসে'][setting('free_period')] ?? 'ফ্রি ফটোকার্ড' ?></span></div><?php endif ?></div></section>

<section class="wrap sec" id="templates"><h2>ফটোকার্ডের নমুনা</h2><p class="sub">শিরোনাম, ছবি আর লোগো দিন। আপনার প্রতিষ্ঠানের রঙে ফেসবুকের জন্য কার্ড তৈরি।</p><?php gallery(4) ?><p class="more"><a class="ghost" href="photocard.php">ফটোকার্ড কীভাবে কাজ করে</a> <a class="ghost" href="templates.php">সব <?= bn(count($T)) ?>টি টেমপ্লেট</a></p></section>

<section class="tint"><div class="wrap sec"><h2>যেভাবে কাজ করে</h2><ol class="steps"><li><b>কাজ বাছুন</b><span>ফটোকার্ড, আবেদন, চুক্তি বা সিভি, যেটি দরকার।</span></li><li><b>তথ্য দিন</b><span>ঘর ভরুন, বা গ্রাহকের পাঠানো লেখা পেস্ট করুন।</span></li><li><b>প্রিন্ট বা ডাউনলোড</b><span>পাশে দেখে নিন, দরকারে কাগজের ওপরই বদলান।</span></li></ol></div></section>

<section class="wrap sec" id="price"><h2>দাম</h2><p class="sub"><?= $on ? 'আগে ফ্রিতে দেখে নিন, দরকার হলে প্যাকেজ নিন।' : 'এখন সবার জন্য ফ্রি।' ?><?= ['all' => ' দোকানের কাজ করতে অ্যাকাউন্টও লাগে না।', 'login' => ' দোকানের সব কাজ অ্যাকাউন্ট থাকলেই ফ্রি।'][setting('docs_rule')] ?? ' দোকানের কাজ প্যাকেজের সঙ্গে।' ?> <?= tools_text() ?></p><?php prices() ?></section>
<section class="wrap sec" id="faq" style="padding-top:0"><h2>প্রশ্নোত্তর</h2><?php faqs(['tool', 'doc', 'stamp', 'priv', 'mobile', 'photo']) ?><p style="margin-top:22px"><a href="help.php#faq">আরও প্রশ্নের উত্তর</a></p></section>
</main><?php site_footer(); card_scripts(); doc_scripts() ?><script src="<?= v('js/motion.js') ?>"></script>
</body></html>
