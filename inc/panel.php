<?php
/* ব্যবসায়ীর অ্যাডমিন প্যানেলের খোলস: পাশে মেনু, উপরে দোকানের নাম। সাইটের অ্যাডমিন প্যানেল আলাদা (admin/) */
const PANEL_MENU = ['home' => ['shop-home.php', 'সারাংশ', 'M4 12 12 5l8 7M6 10v9h12v-9'], 'orders' => ['shop.php', 'অর্ডার', 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h7'], 'income' => ['shop-income.php', 'আয়ের হিসাব', 'M4 20V4M4 20h16M8 16v-4M12 16V8M16 16v-6'], 'prices' => ['shop-setup.php?t=prices', 'দাম', 'M4 12V4h8l8 8-8 8zM8 8h.01'], 'poster' => ['shop-setup.php?t=poster', 'QR পোস্টার', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2M20 14v6h-6'], 'info' => ['shop-setup.php?t=info', 'দোকানের সেটিং', 'M4 7h10M18 7h2M4 17h2M10 17h10M16 5v4M8 15v4']];
/* দোকানদার ছাড়া কেউ ঢোকে না; লগইন না থাকলে লগইনের পর এখানেই ফেরে। [ইউজার, দোকান] */
function need_shopkeeper(bool $make = false): array {
  if (!shop_on()) go(me() ? 'account.php' : 'index.php');
  $u = me(); if (!$u) { $_SESSION['next'] = ['shop-home.php', time()]; go(isset($_GET['start']) && setting('signup') === '1' ? 'register.php' : 'login.php'); }
  if (!shop_allowed($u)) { flash('এটি প্যাকেজের সুবিধা। প্যাকেজ নিলে চালু হবে।', true); go('account.php'); }
  $t = my_shop($u, $make); if (!$t) go('shop-setup.php?t=info&new=1'); return [$u, $t];
}
function icon(string $d): string { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.700" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>'; }
/* $bare: প্রথমবার সাজানোর সময় মেনু থাকে না */
function panel_top(array $t, string $on, string $title, string $class = '', bool $bare = false): void {
  $n = $bare ? 0 : (int)val("SELECT COUNT(*) FROM jobs WHERE tenant_id = ? AND status = 'waiting'", [$t['id']]); $logo = shop_logo($t); head($title . ' | ' . $t['name'], ['shop']); ?>
<style id="page-css"></style><body class="panel <?= $class . ($bare ? ' bare' : '') ?>"><aside class="side"><a class="sbrand" href="<?= $bare ? 'index.php' : 'shop-home.php' ?>"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php else: ?><img src="<?= v('img/icon.svg') ?>" alt=""><?php endif ?><span><b><?= e($t['name']) ?></b><?php if (!$bare): ?><i class="<?= $t['open'] ? 'on' : 'off' ?>"><?= $t['open'] ? 'অর্ডার নিচ্ছে' : 'অর্ডার নেওয়া বন্ধ' ?></i><?php endif ?></span></a>
<?php if (!$bare): ?><nav aria-label="দোকানের প্যানেল"><?php foreach (PANEL_MENU as $k => [$h, $l, $i]): ?><a href="<?= $h ?>"<?= $on === $k ? ' aria-current="page"' : '' ?>><?= icon($i) . $l ?><?php if ($k === 'orders'): ?><em id="wait"<?= $n ? '' : ' hidden' ?>><?= bn($n) ?></em><?php endif ?></a><?php endforeach ?></nav><script>document.querySelector('.side nav [aria-current]')?.scrollIntoView({block:'nearest',inline:'center'})</script><?php endif ?>
<div class="sout"><a href="index.php">সব টুল দেখুন</a><form method="post" action="logout.php"><?= csrf_field() ?><button>লগআউট</button></form></div></aside>
<?php }
function panel_flash(): void { if ($f = flash()): ?><p class="flash<?= $f[1] ? ' bad' : '' ?>" role="status"><?= e($f[0]) ?></p><?php endif; }
