<?php
/* দোকানদারের পেজ: আসা অর্ডার, ফাইল দেখা, প্রিন্ট, টাকা */
require __DIR__ . '/inc/lib.php'; require __DIR__ . '/inc/panel.php'; [$u, $t] = need_shopkeeper();
$P = prices_of((int)$t['id']); if (!$P['print']) go('shop-home.php'); $o = opts($t);
$ME = ['csrf' => csrf(), 'print' => $P['print'], 'papers' => array_map(fn($p) => [$p[0], $p[2], $p[3]], PAPERS), 'counter' => setting('shop_counter') === '1', 'payFirst' => (bool)$o['pay_first'], 'name' => $t['name'], 'site' => site_url(), 'today' => date('Y-m-d')];
panel_top($t, 'orders', 'অর্ডার', 'desk'); ?>
<main class="shop"><header class="dhead"><h1>অর্ডার</h1><dl id="sum"></dl><nav><button type="button" id="sound" aria-pressed="false">শব্দ চালু করুন</button></nav></header>
<div class="dbody"><section class="queue"><div class="tabs" role="group" aria-label="অর্ডারের অবস্থা" id="tabs"></div><div id="list" aria-live="polite"></div></section><section class="job" id="job"><p class="empty">বাঁয়ের তালিকা থেকে একটি অর্ডার বাছুন।</p></section></div></main>
<p id="toast" role="status" hidden></p><dialog id="dlg"></dialog><iframe id="pf" title="প্রিন্ট" aria-hidden="true" tabindex="-1"></iframe>
<script>window.DESK=<?= json_encode($ME, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><script src="<?= v('js/shop.js') ?>"></script></body></html>
