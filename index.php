<?php
/* মূল পাতা: ফটোকার্ড ও দোকানের কাজ, দুই সেবার শুরু এখানে */
require __DIR__ . '/inc/lib.php';
$u = me(); $on = is_on(); $T = live_templates(); $D = docs(); $N = array_intersect_key($D, array_flip(DOC_POP)) + $D; $pop = array_keys(array_slice(array_replace(array_intersect_key(array_flip(DOC_POP), $D), $N), 0, 7)); $free = (int)setting('free_limit'); $K = tools(); $KP = array_slice(array_replace(array_intersect_key(array_flip(TOOL_POP), $K), array_intersect_key($K, array_flip(TOOL_POP)) + $K), 0, 9, true);
$tp = isset($T['tvbar']) ? 'tvbar' : (string)array_key_first($T); $show = array_intersect_key($D, array_flip(['chakri', 'bari-vara', 'cv-bangla', 'gd', 'photo']));
head(setting('site_name') . ': ফটোকার্ড, দোকানের কাগজ, PDF ও ছবির টুল', ['home', 'paper', 'docs', 'tools'], 'নিউজ ফটোকার্ড, আবেদন, চুক্তিপত্র, সিভি, PDF ও ছবির কাজ। ঘর ভরুন, প্রিন্ট বা ডাউনলোড করুন।'); ?>
<body class="home"><?php site_header('home') ?>
<main>
<section class="wrap hero hub"><div class="tasks"><h1>ফটোকার্ড, দোকানের কাগজ, PDF আর ছবির টুল: সব এক জায়গায়</h1><p>কী বানাবেন লিখুন বা নিচে থেকে বাছুন।</p>
<div class="cta findbar"><input id="find" type="search" data-pop placeholder="যেমন: জিডি, KB কমানো, বিজয়" aria-label="কী বানাবেন" autocomplete="off"></div>
<div class="pop"><a href="card.php" data-pop data-cat="card" data-find="ফটোকার্ড নিউজ কার্ড খবর ফেসবুক পোস্ট photocard news card">নিউজ ফটোকার্ড</a><?php foreach ($D as $id => $d): ?><a href="<?= doc_link($id) ?>" data-cat="<?= $d[1] ?>"<?= in_array($id, $pop, true) ? ' data-pop' : ' hidden' ?> data-find="<?= e("$d[0] $d[2] " . DOC_CATS[$d[1]]) ?>"><?= e($d[0]) ?></a><?php endforeach; foreach ($K as $id => $t): ?><a href="tool.php?t=<?= $id ?>" data-cat="tool"<?= in_array($id, ['pdf-small', 'bg-remove', 'ocr'], true) ? ' data-pop' : ' hidden' ?> data-find="<?= e("$t[0] $t[3] " . TOOL_CATS[$t[1]]) ?>"><?= $t[0] ?></a><?php endforeach ?></div><p id="none" hidden>এই নামে কিছু নেই। <a href="docs.php">দোকানের কাজ</a> বা <a href="tools.php">টুলস</a> দেখুন।</p></div>
<div class="fan stack" role="img" aria-label="ফটোকার্ড, স্ট্যাম্পের চুক্তিপত্র ও আবেদনের নমুনা"><canvas data-t="<?= e($tp) ?>" data-n="0" data-c="0" width="600" height="600"></canvas><span class="mini" data-doc="bari-vara"></span><span class="mini" data-doc="chakri"></span></div></section>

<section class="wrap" aria-label="এক নজরে"><div class="nums"><div><b><?= bn(count($T)) ?></b><span>ফটোকার্ড টেমপ্লেট</span></div><div><b><?= bn(count($D)) ?></b><span>দোকানের কাজ</span></div><div><b><?= bn(count($K)) ?></b><span>PDF, ছবি ও লেখার টুল</span></div><?php if ($on && $free): ?><div><b><?= num($free) ?></b><span><?= ['day' => 'ফ্রি ফটোকার্ড, প্রতিদিন', 'month' => 'ফ্রি ফটোকার্ড, প্রতি মাসে'][setting('free_period')] ?? 'ফ্রি ফটোকার্ড' ?></span></div><?php endif ?></div></section>

<?php if ($show): ?><section class="tint"><div class="wrap sec"><h2>দোকানের কাজ</h2><p class="sub">গ্রাহকের তথ্য একবার দিন, কাগজ নিজে থেকেই তৈরি। টাকার অঙ্ক কথায়, তারিখ বাংলায়, লেখা পাতায় সাজানো।</p><div class="papers"><?php foreach ($show as $id => $d): ?><a href="<?= doc_link($id) ?>"><?php doc_thumb($id) ?><?= e($d[0]) ?></a><?php endforeach ?></div><p class="more"><a class="ghost" href="docs.php">সব <?= bn(count($D)) ?>টি কাজ দেখুন</a></p></div></section><?php endif ?>

<section class="wrap sec" id="templates"><h2>নিউজ ফটোকার্ড</h2><p class="sub">শিরোনাম, ছবি আর লোগো দিন। আপনার প্রতিষ্ঠানের রঙে ফেসবুকের জন্য কার্ড তৈরি।</p><?php gallery(4) ?><p class="more"><a class="ghost" href="photocard.php">ফটোকার্ড কীভাবে কাজ করে</a> <a class="ghost" href="templates.php">সব <?= bn(count($T)) ?>টি টেমপ্লেট</a></p></section>

<?php if ($KP): ?><section class="wrap sec" id="tools" style="padding-top:0"><h2>টুলস</h2><p class="sub">PDF ছোট করা থেকে বিজয় বদলানো। ফাইল আপনার ডিভাইসেই থাকে, আমাদের সার্ভারে যায় না।</p><?php tool_items($KP) ?><p class="more"><a class="ghost" href="tools.php">সব <?= bn(count($K)) ?>টি টুল দেখুন</a></p></section><?php endif ?>

<section class="tint"><div class="wrap sec"><h2>যেভাবে কাজ করে</h2><ol class="steps"><li><b>কাজ বাছুন</b><span>ফটোকার্ড, আবেদন, চুক্তি বা সিভি, যেটি দরকার।</span></li><li><b>তথ্য দিন</b><span>ঘর ভরুন, বা গ্রাহকের পাঠানো লেখা পেস্ট করুন।</span></li><li><b>প্রিন্ট বা ডাউনলোড</b><span>পাশে দেখে নিন, দরকারে কাগজের ওপরই বদলান।</span></li></ol></div></section>

<section class="wrap sec" id="price"><h2>দাম</h2><p class="sub"><?= $on ? 'আগে ফ্রিতে দেখে নিন, দরকার হলে প্যাকেজ নিন।' : 'এখন সবার জন্য ফ্রি।' ?><?= ['all' => ' দোকানের কাজ করতে অ্যাকাউন্টও লাগে না।', 'login' => ' দোকানের সব কাজ অ্যাকাউন্ট থাকলেই ফ্রি।'][setting('docs_rule')] ?? ' দোকানের কাজ প্যাকেজের সঙ্গে।' ?> <?= tools_text() ?></p><?php prices() ?></section>
<section class="wrap sec" id="faq" style="padding-top:0"><h2>প্রশ্নোত্তর</h2><?php faqs(['tool', 'doc', 'stamp', 'priv', 'mobile', 'photo']) ?><p style="margin-top:22px"><a href="help.php#faq">আরও প্রশ্নের উত্তর</a></p></section>
</main><?php site_footer(); card_scripts(); doc_scripts() ?><script src="<?= v('js/motion.js') ?>"></script>
</body></html>
