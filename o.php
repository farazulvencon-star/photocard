<?php
/* গ্রাহকের অর্ডার পেজ: ?s=দোকানের কোড। অ্যাকাউন্ট লাগে না। ছোট লিংক /o/কোড এখানেই আসে */
require __DIR__ . '/inc/lib.php'; $t = shop_on() ? shop_by_code(is_string($_GET['s'] ?? null) ? $_GET['s'] : '') : null;
if (!$t) { http_response_code(404); open_page('দোকানটি পাওয়া যায়নি', 'QR কোডটি পুরোনো হতে পারে। দোকানে জিজ্ঞেস করুন।', ''); close_page(); exit; }
$o = opts($t); $P = prices_of((int)$t['id']); $open = $t['open'] && $P['print'];
$ME = ['shop' => $t['code'], 'csrf' => csrf(), 'open' => (bool)$open, 'print' => $P['print'], 'extra' => $P['extra'] ?: new stdClass, 'papers' => array_map(fn($p) => [$p[0], $p[1]], PAPERS), 'mb' => (int)setting('shop_file_mb'), 'max' => (int)setting('shop_files'), 'needPhone' => (bool)$o['need_phone'], 'keepWait' => (int)$o['keep_wait'], 'keepDone' => (int)$o['keep_done'], 'payFirst' => (bool)$o['pay_first']];
head($t['name'] . ' | প্রিন্ট অর্ডার', ['shop']); $logo = shop_logo($t); ?>
<body class="cust"><header class="shead"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php endif ?><div><h1><?= e($t['name']) ?></h1><p><?= e($t['address']) ?></p></div><button type="button" id="lang" lang="en">English</button></header>
<main id="app"><?php if (!$open): ?><p class="empty" data-t="closed">দোকানটি এখন অনলাইনে অর্ডার নিচ্ছে না। কাউন্টারে কথা বলুন।</p><?php else: ?>
<section><h2 data-t="files">ফাইল দিন</h2><label class="take"><b data-t="pick">ফাইল বা ছবি বাছুন</b><span id="limit"></span><input type="file" id="pick" multiple accept=".pdf,.docx,image/jpeg,image/png,image/webp,application/pdf"></label><ol id="files"></ol></section>
<section id="exbox" hidden><h2 data-t="extra">আর কিছু লাগবে?</h2><div id="extras"></div></section>
<section id="who" hidden><h2 data-t="you">আপনার তথ্য</h2><label for="name" data-t="name">নাম</label><input id="name" maxlength="60" autocomplete="name"><label for="phone"><span data-t="phone">মোবাইল নম্বর</span> <?php if (!$o['need_phone']): ?><i data-t="opt">(না দিলেও চলে)</i><?php endif ?></label><input id="phone" type="tel" inputmode="tel" maxlength="20" autocomplete="tel"><label for="note"><span data-t="note">দোকানকে কিছু বলার থাকলে</span> <i data-t="opt">(না দিলেও চলে)</i></label><textarea id="note" rows="2" maxlength="300"></textarea><input id="site" name="site" tabindex="-1" autocomplete="off" aria-hidden="true" class="trap"><p class="safe" id="safe"></p></section>
<?php if ($o['note']): ?><p class="snote"><?= e($o['note']) ?></p><?php endif ?><?php endif ?></main>
<div class="obar" id="bar" hidden><div><span data-t="total">মোট</span><b id="total" aria-live="polite">…</b></div><button type="button" id="send" data-t="send">অর্ডার দিন</button><p id="msg" role="status"></p></div>
<footer class="sfoot"><a href="index.php"><?= e(setting('site_name')) ?></a> <a href="policy.php" data-t="policy">গোপনীয়তা</a></footer>
<script>window.SHOP=<?= json_encode($ME, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><script src="<?= v('js/order-text.js') ?>"></script><script src="<?= v('js/order.js') ?>"></script></body></html>
