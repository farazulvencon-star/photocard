<?php
/* মূল পাতা: বড় টুলগুলো ছবিসহ, ভেতরের কাজ group.php-তে */
require __DIR__ . '/inc/lib.php';
$u = me(); $on = is_on(); $G = tile_groups(); $T = live_templates(); $D = docs(); $K = tools(); $free = (int)setting('free_limit');
head(setting('site_name') . ': ফটোকার্ড, দোকানের কাগজ, PDF ও ছবির টুল', ['home', 'paper', 'docs', 'tools'], 'নিউজ ফটোকার্ড, আবেদন, চুক্তিপত্র, সিভি, PDF ও ছবির কাজ। ঘর ভরুন, প্রিন্ট বা ডাউনলোড করুন।'); ?>
<body class="home"><?php site_header('home') ?>
<main>
<section class="wrap tasks launch"><h1>কোন টুল লাগবে?</h1><p class="lead">টুলের ছবিতে চাপ দিন। ভেতরে সেই টুলের সব কাজ পাবেন।</p>
<div class="findbar"><input id="find" type="search" data-late placeholder="যেমন: জিডি, KB কমানো, বিজয়" aria-label="কাজ খুঁজুন" autocomplete="off"></div>
<div class="suites" id="suites"><?php if (shop_on()): ?><a class="suite wide" href="qr-order.php"><img src="<?= v('img/tools/qr.webp') ?>" width="1080" height="660" alt=""><span class="t"><b>দোকানের QR প্রিন্ট অর্ডার</b><span>নিজের দোকানের QR বানান। গ্রাহক স্ক্যান করে ফাইল পাঠাবেন, আপনি নিজের প্যানেলে অর্ডার, প্রিন্ট আর টাকার হিসাব পাবেন।</span><em>দোকানের QR বানান</em></span></a><?php endif; $n = 0; foreach (SUITES as $k => [$a, $l]): if (empty($G[$k])) continue; ?><a class="suite" href="group.php?g=<?= $k ?>"><img src="<?= v("img/tools/$k.webp") ?>" width="1080" height="660" alt=""<?= $n++ > 5 ? ' loading="lazy"' : '' ?>><span class="t"><b><?= $a ?></b><span><?= $l ?></span><em><?= bn(count($G[$k][1])) ?>টি কাজ</em></span></a><?php endforeach ?></div>
<div class="tiles" id="hits" hidden><?php if (shop_on()) tile('qr-order.php', 'qr', 'দোকানের QR প্রিন্ট অর্ডার', 'গ্রাহক স্ক্যান করে ফাইল পাঠাবেন', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2M20 14v6h-6', 'qr code order print shop kiosk কিউআর কিউ আর স্ক্যান অর্ডার টোকেন দোকান প্যানেল'); ?><?php foreach ($G as $k => [$n, $x]) foreach ($x as [$h, $a, $l, $i, $w]) tile($h, $k, $a, $l, $i, "$w $n " . (SUITES[$k][0] ?? '')) ?></div><p id="none" hidden>এই নামে কিছু নেই। অন্য নামে খুঁজুন, বা <a href="doc.php?d=abedon">যেকোনো আবেদন</a> নিজের মতো লিখুন।</p></section>

<section class="wrap" aria-label="এক নজরে"><div class="nums"><div><b><?= bn(count($T)) ?></b><span>ফটোকার্ড টেমপ্লেট</span></div><div><b><?= bn(count($D)) ?></b><span>দোকানের কাজ</span></div><div><b><?= bn(count($K)) ?></b><span>PDF, ছবি ও লেখার টুল</span></div><?php if ($on && $free): ?><div><b><?= num($free) ?></b><span><?= ['day' => 'ফ্রি ফটোকার্ড, প্রতিদিন', 'month' => 'ফ্রি ফটোকার্ড, প্রতি মাসে'][setting('free_period')] ?? 'ফ্রি ফটোকার্ড' ?></span></div><?php endif ?></div></section>

<section class="wrap sec" id="templates"><h2>ফটোকার্ডের নমুনা</h2><p class="sub">শিরোনাম, ছবি আর লোগো দিন। আপনার প্রতিষ্ঠানের রঙে ফেসবুকের জন্য কার্ড তৈরি।</p><?php gallery(4) ?><p class="more"><a class="ghost" href="photocard.php">ফটোকার্ড কীভাবে কাজ করে</a> <a class="ghost" href="templates.php">সব <?= bn(count($T)) ?>টি টেমপ্লেট</a></p></section>

<section class="tint"><div class="wrap sec"><h2>যেভাবে কাজ করে</h2><ol class="steps"><li><b>কাজ বাছুন</b><span>ফটোকার্ড, আবেদন, চুক্তি বা সিভি, যেটি দরকার।</span></li><li><b>তথ্য দিন</b><span>ঘর ভরুন, বা গ্রাহকের পাঠানো লেখা পেস্ট করুন।</span></li><li><b>প্রিন্ট বা ডাউনলোড</b><span>পাশে দেখে নিন, দরকারে কাগজের ওপরই বদলান।</span></li></ol></div></section>

<section class="wrap sec" id="price"><h2>দাম</h2><p class="sub"><?= $on ? 'আগে ফ্রিতে দেখে নিন, দরকার হলে প্যাকেজ নিন।' : 'এখন সবার জন্য ফ্রি।' ?><?= ['all' => ' দোকানের কাজ করতে অ্যাকাউন্টও লাগে না।', 'login' => ' দোকানের সব কাজ অ্যাকাউন্ট থাকলেই ফ্রি।'][setting('docs_rule')] ?? ' দোকানের কাজ প্যাকেজের সঙ্গে।' ?> <?= tools_text() ?></p><?php prices() ?></section>
<section class="wrap sec" id="faq" style="padding-top:0"><h2>প্রশ্নোত্তর</h2><?php faqs(['tool', 'doc', 'stamp', 'priv', 'mobile', 'photo']) ?><p style="margin-top:22px"><a href="help.php#faq">আরও প্রশ্নের উত্তর</a></p></section>
</main><?php site_footer(); card_scripts(); doc_scripts() ?><script src="<?= v('js/motion.js') ?>"></script>
</body></html>
