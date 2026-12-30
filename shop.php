<?php
/* দোকানদারের পেজ: আসা অর্ডার, ফাইল দেখা, প্রিন্ট, টাকা */
require __DIR__ . '/inc/lib.php'; $u = need_user(); if (!shop_on()) go('account.php'); if (!shop_allowed($u)) { flash('এটি প্যাকেজের সুবিধা। প্যাকেজ নিলে চালু হবে।', true); go('account.php'); }
$t = my_shop($u, true); $P = prices_of((int)$t['id']); if (!$P['print']) go('shop-setup.php'); $o = opts($t);
$ME = ['csrf' => csrf(), 'print' => $P['print'], 'papers' => array_map(fn($p) => [$p[0], $p[2], $p[3]], PAPERS), 'payFirst' => (bool)$o['pay_first'], 'name' => $t['name'], 'site' => site_url(), 'today' => date('Y-m-d')];
head('আমার দোকান | ' . setting('site_name'), ['shop']); ?>
<style id="page-css"></style><body class="desk"><?php site_header('shop') ?>
<main class="shop"><header class="dhead"><div><h1><?= e($t['name']) ?></h1><p class="<?= $t['open'] ? 'on' : 'off' ?>"><?= $t['open'] ? 'অর্ডার নিচ্ছে' : 'অর্ডার নেওয়া বন্ধ আছে' ?></p></div><dl id="sum"></dl><nav><button type="button" id="sound" aria-pressed="false">শব্দ চালু করুন</button><a href="shop-setup.php">দাম ও সেটিং</a><a href="shop-setup.php#poster">QR পোস্টার</a></nav></header>
<div class="dbody"><section class="queue"><div class="tabs" role="group" aria-label="অর্ডারের অবস্থা" id="tabs"></div><div id="list" aria-live="polite"></div></section><section class="job" id="job"><p class="empty">বাঁয়ের তালিকা থেকে একটি অর্ডার বাছুন।</p></section></div></main>
<p id="toast" role="status" hidden></p><dialog id="dlg"></dialog><iframe id="pf" title="প্রিন্ট" aria-hidden="true" tabindex="-1"></iframe>
<script>window.DESK=<?= json_encode($ME, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><script src="<?= v('js/shop.js') ?>"></script></body></html>
