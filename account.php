<?php
require __DIR__ . '/inc/lib.php';
$u = need_user(); $auto = setting('auto_on') === '1'; $plans = rows('SELECT * FROM plans WHERE active = 1 ORDER BY sort, price'); $pay = pay_methods(); $on = setting('premium_on') === '1';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  need_csrf();
  if (post('do') === 'pass') {
    $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
    if (tried('login', $u['login'] . '|' . ip(), 900) >= 8) flash('অনেকবার ভুল হয়েছে। ১৫ মিনিট পর চেষ্টা করুন।', true);
    elseif (!password_verify(is_string($_POST['old'] ?? null) ? $_POST['old'] : '', $u['pass'])) { attempt('login', $u['login'] . '|' . ip()); flash('বর্তমান পাসওয়ার্ড মেলেনি।', true); }
    elseif (mb_strlen($new) < 8) flash('নতুন পাসওয়ার্ড অন্তত ৮ অক্ষরের দিন।', true);
    else { q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); sign_in(row('SELECT * FROM users WHERE id = ?', [$u['id']])); flash('পাসওয়ার্ড বদলেছে।'); }
  } elseif (post('do') === 'cancel') {
    if (q("UPDATE orders SET status = 'rejected', reason = 'আপনি বাতিল করেছেন', decided_at = ? WHERE id = ? AND user_id = ? AND status = 'pending'", [now(), (int)post('oid'), $u['id']])->rowCount()) flash('আবেদনটি বাতিল হয়েছে। ঠিক তথ্য দিয়ে আবার জমা দিতে পারেন।');
  } elseif (post('do') === 'buy' && $on) {
    $p = row('SELECT * FROM plans WHERE id = ? AND active = 1', [(int)post('plan')]); $m = post('method', 40);
    $from = preg_replace('/\D/', '', en(post('sender', 30))); $trx = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', en(post('trx', 40))));
    if (!$p || !isset($pay[$m])) flash('প্যাকেজ ও পেমেন্টের মাধ্যম বাছুন।', true);
    elseif (tried('buy', (string)$u['id'], 86400) >= 15) flash('আজ অনেকবার জমা দিয়েছেন। কাল চেষ্টা করুন বা যোগাযোগ করুন।', true);
    elseif (strlen($from) < 11 || strlen($from) > 14) flash('যে নম্বর থেকে টাকা পাঠিয়েছেন, পুরো নম্বরটি দিন।', true);
    elseif (strlen($trx) < 6) flash('লেনদেন নম্বর (TrxID) ঠিক করে দিন।', true);
    elseif (val("SELECT 1 FROM orders WHERE trx = ? AND status <> 'rejected' LIMIT 1", [$trx])) flash('এই লেনদেন নম্বর আগেই জমা হয়েছে।', true);
    elseif (val("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status = 'pending'", [$u['id']]) >= 3) flash('আপনার আগের আবেদনগুলো যাচাই হওয়া পর্যন্ত অপেক্ষা করুন।', true);
    else { q('INSERT INTO orders (user_id, plan_name, price, days, cards, method, sender, trx, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$u['id'], $p['name'], $p['price'], $p['days'], $p['cards'], $m, preg_replace('/^88(?=01)/', '', $from), $trx, now()]); $oid = (int)db()->lastInsertId(); attempt('buy', (string)$u['id']);
      flash(match_order($oid) === 'approved' ? 'পেমেন্ট মিলেছে, প্রিমিয়াম চালু হয়েছে।' : 'পেমেন্টের তথ্য জমা হয়েছে। মিললেই প্রিমিয়াম চালু হবে।'); }
  }
  go('account.php');
}
foreach (rows("SELECT id FROM orders WHERE user_id = ? AND status = 'pending'", [$u['id']]) as $o) $mt[(int)$o['id']] = match_order((int)$o['id']);
if (in_array('approved', $mt ?? [], true)) { flash('পেমেন্ট মিলেছে, প্রিমিয়াম চালু হয়েছে।'); go('account.php'); }
$q = quota($u); $orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$u['id']]);
page_top('আমার অ্যাকাউন্ট', $u['name'], 'account'); if (shop_allowed($u)): ?>
<section class="quota"><p><b>QR প্রিন্ট অর্ডার</b><br>গ্রাহক QR স্ক্যান করে ফাইল পাঠাবেন, আপনি এখানে পাবেন।</p><p><a class="btn main" href="<?= my_shop($u) ? 'shop-home.php">আমার দোকান' : 'qr-order.php">দোকানের QR বানান' ?></a></p></section><?php endif ?>
<section class="quota"><p class="big"><?= $q['left'] === null ? 'সীমা নেই' : bn($q['left']) ?></p><p><?= $q['left'] === null ? 'যত খুশি কার্ড বানাতে পারবেন' : 'টি কার্ড বাকি' ?><?php if (is_premium($u)): ?><br><b>প্রিমিয়াম<?= $u['plan_name'] ? ' (' . e($u['plan_name']) . ')' : '' ?></b>, মেয়াদ <?= day($u['premium_until']) ?><?php endif ?></p></section>
<?php if ($on && $u['role'] !== 'admin'): ?><section><h2><?= is_premium($u) ? 'মেয়াদ বাড়ান' : 'প্রিমিয়াম নিন' ?></h2>
<?php if (!$plans || !$pay): ?><p>প্রিমিয়াম নিতে<?= setting('contact') ? ' যোগাযোগ করুন: ' . e(setting('contact')) : ' সাইটের অ্যাডমিনকে জানান' ?>।</p><?php else: ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="buy">
<fieldset class="plans"><legend>প্যাকেজ</legend><?php foreach ($plans as $i => $p): ?><label><input type="radio" name="plan" value="<?= $p['id'] ?>" required<?= $i ? '' : ' checked' ?>><span><b><?= e($p['name']) ?></b><strong><?= taka($p['price']) ?></strong><?= bn($p['days']) ?> দিন, <?= $p['cards'] ? num($p['cards']) . 'টি কার্ড' : 'কার্ডের সীমা নেই' ?><?php if ($p['info']): ?><small><?= e($p['info']) ?></small><?php endif ?></span></label><?php endforeach ?></fieldset>
<p><?= nl2br(e(setting('pay_help'))) ?></p><?php if ($auto): ?><p class="note"><?= phone_ok() ? 'টাকা পাঠানোর পর SMS-এ পাওয়া TrxID দিন। মিলে গেলে প্রিমিয়াম নিজে থেকেই চালু হবে।' : 'এখন যাচাইয়ে একটু দেরি হতে পারে। TrxID দিয়ে রাখুন, মিললেই প্রিমিয়াম চালু হবে।' ?></p><?php endif ?>
<fieldset class="pay"><legend>কোথায় টাকা পাঠিয়েছেন</legend><?php $i = 0; foreach ($pay as $n => $no): ?><label><input type="radio" name="method" value="<?= e($n) ?>" required<?= $i++ ? '' : ' checked' ?>><span><?= e($n) ?> <b><?= e($no) ?></b></span></label><?php endforeach ?></fieldset>
<div class="two"><div><label for="sender">যে নম্বর থেকে পাঠিয়েছেন</label><input id="sender" name="sender" required inputmode="tel" maxlength="20"></div><div><label for="trx">লেনদেন নম্বর (TrxID)</label><input id="trx" name="trx" required maxlength="40" autocapitalize="characters"></div></div>
<button class="main">পেমেন্টের তথ্য জমা দিন</button></form><?php endif ?></section><?php endif ?>
<?php if ($orders): ?><section><h2>পেমেন্টের খবর</h2><ul class="list"><?php foreach ($orders as $o): ?><li><div><b><?= e($o['plan_name']) ?>, <?= taka($o['price']) ?></b><small><?= e($o['method']) ?>, <?= e($o['trx']) ?>, <?= day($o['created_at']) ?></small><?php if ($o['reason']): ?><small>কারণ: <?= e($o['reason']) ?></small><?php endif; if ($o['status'] === 'pending'): ?><small class="why"><?= e(MATCH_TEXT[$mt[(int)$o['id']] ?? 'off'] ?? '') ?></small><form method="post"><?= csrf_field() ?><input type="hidden" name="oid" value="<?= $o['id'] ?>"><button class="small" name="do" value="cancel">বাতিল করে আবার দিন</button></form><?php endif ?></div><span class="st <?= e($o['status']) ?>"><?= ['pending' => 'যাচাই চলছে', 'approved' => 'অনুমোদিত', 'rejected' => 'বাতিল'][$o['status']] ?></span></li><?php endforeach ?></ul></section><?php endif ?>
<?php if ($cards = rows('SELECT id, title, tpl, data IS NOT NULL AS ok, created_at FROM cards WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$u['id']])): $tn = templates(); ?><section><h2>আমার কার্ড</h2><ul class="list"><?php foreach ($cards as $c): ?><li><div><b><?= e($c['title']) ?></b><small><?= e($tn[$c['tpl']] ?? '') ?>, <?= day($c['created_at'], true) ?></small></div><?php if ($c['ok']): ?><a class="st" href="card.php?card=<?= $c['id'] ?>">আবার খুলুন</a><?php endif ?></li><?php endforeach ?></ul></section><?php endif ?>
<section><h2>পাসওয়ার্ড বদলান</h2><form method="post" class="slim"><?= csrf_field() ?><input type="hidden" name="do" value="pass"><label for="old">বর্তমান পাসওয়ার্ড</label><input id="old" name="old" type="password" required autocomplete="current-password"><label for="new">নতুন পাসওয়ার্ড</label><input id="new" name="new" type="password" required minlength="8" autocomplete="new-password"><button>পাসওয়ার্ড বদলান</button></form></section>
<?php if ($auto && !empty($mt)): ?><script>{let n=0;const was=<?= json_encode(array_map(fn($k, $v) => [$k, $v], array_keys($mt), $mt)) ?>;const f=async()=>{if(++n>80)return;try{const r=await(await fetch('api.php',{method:'POST',headers:{'X-CSRF':'<?= csrf() ?>'},body:new URLSearchParams({do:'orders'})})).json();if(r.ok&&JSON.stringify(r.orders)!==JSON.stringify(was)&&!(document.activeElement?.matches('input')&&document.activeElement.value)){location.reload();return}}catch{}setTimeout(f,n<30?5000:15000)};setTimeout(f,5000)}</script><?php endif ?>
<?php page_end();
