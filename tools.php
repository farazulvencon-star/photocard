<?php
/* সব টুলের তালিকা */
require __DIR__ . '/inc/lib.php'; $T = tools(); $D = docs();
head('টুলস: PDF, ছবি, বিজয়, OCR | ' . setting('site_name'), ['home', 'docs', 'tools'], 'PDF, ছবি, বাংলা লেখা, QR ও হিসাবের ' . bn(count($T)) . 'টি টুল এক জায়গায়।'); ?>
<body><?php site_header('tools') ?><main><section class="wrap phead"><h1>টুলস</h1><p>PDF, ছবি, বাংলা লেখা, QR আর হিসাবের <?= bn(count($T)) ?>টি টুল। আপনার ফাইল এই ডিভাইসেই থাকে, আমাদের সার্ভারে যায় না।</p></section>
<section class="wrap tasks"><div class="findbar"><label for="find">কী করতে চান?</label><input id="find" type="search" placeholder="যেমন: KB কমানো, স্ক্যান, বিজয়" autocomplete="off"></div>
<div class="chips" role="group" aria-label="বিভাগ"><button type="button" data-cat-f="" aria-pressed="true">সব</button><?php foreach (TOOL_CATS as $k => $n): if (in_array($k, array_column($T, 1), true)): ?><button type="button" data-cat-f="<?= $k ?>" aria-pressed="false"><?= $n ?></button><?php endif; endforeach ?></div>
<?php foreach (TOOL_CATS as $k => $n): $in = array_filter($T, fn($t) => $t[1] === $k); if (!$in) continue; ?><section><h2><?= $n ?></h2><?php tool_items($in); if ($k === 'img' && ($x = array_intersect_key($D, DOC_TOOLS))): ?><p class="also">প্রিন্টের জন্য: <?php $i = 0; foreach ($x as $id => $d): echo $i++ ? ', ' : '' ?><a href="<?= doc_link($id) ?>"><?= e($d[0]) ?></a><?php endforeach ?></p><?php endif ?></section><?php endforeach ?>
<p id="none" hidden>এই নামে কোনো টুল নেই। <a href="docs.php">দোকানের কাজে</a> খুঁজে দেখুন।</p></section></main><?php site_footer() ?><script src="<?= v('js/docs-data.js') ?>"></script><script src="<?= v('js/mini.js') ?>"></script></body></html>
