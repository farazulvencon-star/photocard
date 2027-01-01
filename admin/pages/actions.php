<?php if (!defined('IN_ADMIN')) exit;
$do = post('do'); $back = '?p=' . $p; $uid = (int)post('uid');
$T = $uid ? row('SELECT * FROM users WHERE id = ?', [$uid]) : null; if ($uid) $back = '?p=user&id=' . $uid;
$who = $T ? "{$T['name']} ({$T['login']})" : '';
if ($uid && !$T) { flash('ইউজার পাওয়া যায়নি।', true); go('?p=users'); }

if ($do === 'approve' || $do === 'reject') {
  $o = row('SELECT * FROM orders WHERE id = ?', [(int)post('oid')]); $yes = $do === 'approve'; $back = '?p=orders';
  // শর্তসহ UPDATE, তাই দুবার চাপলেও একবারই প্রিমিয়াম যোগ হয়
  $done = $o && tx(function () use ($o, $yes, $A) {
    $n = q("UPDATE orders SET status = ?, reason = ?, decided_at = ?, decided_by = ? WHERE id = ? AND status = 'pending'", [$yes ? 'approved' : 'rejected', $yes ? '' : post('reason', 200), now(), $A['id'], $o['id']])->rowCount();
    if ($n && $yes) { grant((int)$o['user_id'], $o['plan_name'], (int)$o['days'], (int)$o['cards']); use_sms($o); }
    return $n;
  });
  if ($done) { logit(($yes ? 'পেমেন্ট অনুমোদন: ' : 'পেমেন্ট বাতিল: ') . $o['trx'] . ', ' . taka($o['price'])); flash($yes ? 'অনুমোদন হয়েছে, প্রিমিয়াম চালু।' : 'আবেদন বাতিল হয়েছে।'); } else flash('এই আবেদন আগেই দেখা হয়েছে।', true);
}
elseif ($do === 'pricing') {
  foreach (['premium_on', 'watermark'] as $k) save_setting($k, isset($_POST[$k]) ? '1' : '0');
  save_setting('free_limit', (string)post_int('free_limit', 0, 100000)); $x = post('free_period'); save_setting('free_period', in_array($x, ['once', 'day', 'month'], true) ? $x : 'once');
  logit('ফ্রি সীমা বদল: ' . post_int('free_limit', 0, 100000) . ', প্রিমিয়াম ' . (isset($_POST['premium_on']) ? 'চালু' : 'বন্ধ')); flash('ফ্রি সীমার নিয়ম সেভ হয়েছে।');
}
elseif ($do === 'pay') { foreach (PAY as $k => $n) save_setting($k, post($k, 60)); save_setting('pay_help', post('pay_help', 600)); logit('পেমেন্ট নম্বর বদল'); flash('পেমেন্টের নম্বর সেভ হয়েছে।'); }
elseif ($do === 'plan') {
  $d = [post('name', 80), post_int('price', 0, 10000000), post_int('days', 1, 36500), post_int('cards', 0, 1000000), post('info', 200), isset($_POST['active']) ? 1 : 0, post_int('sort', 0, 999)]; $id = (int)post('id');
  if ($d[0] === '') flash('প্যাকেজের নাম দিন।', true);
  else { $id ? q('UPDATE plans SET name=?, price=?, days=?, cards=?, info=?, active=?, sort=? WHERE id=?', [...$d, $id]) : q('INSERT INTO plans (name, price, days, cards, info, active, sort) VALUES (?,?,?,?,?,?,?)', $d); logit("প্যাকেজ সেভ: {$d[0]}, " . taka($d[1])); flash('প্যাকেজ সেভ হয়েছে।'); }
}
elseif ($do === 'plan_del') { q('DELETE FROM plans WHERE id = ?', [(int)post('id')]); logit('প্যাকেজ মুছেছেন'); flash('প্যাকেজ মোছা হয়েছে। আগের ক্রেতাদের মেয়াদ ঠিক আছে।'); }
elseif ($do === 'templates') {
  $r = []; $on = 0; $in = is_array($_POST['t'] ?? null) ? $_POST['t'] : [];
  foreach (templates() as $id => $n) { $v = $in[$id] ?? 'all'; $v = in_array($v, ['all', 'premium', 'off'], true) ? $v : 'all'; if ($v !== 'all') $r[$id] = $v; if ($v !== 'off') $on++; }
  if (!$on) flash('অন্তত একটি টেমপ্লেট চালু রাখুন।', true); else { save_setting('tpl_rules', json_encode((object)$r)); logit('টেমপ্লেটের নিয়ম বদল'); flash('টেমপ্লেটের নিয়ম সেভ হয়েছে।'); }
}
elseif ($do === 'docs') { $r = post('docs_rule'); $on = is_array($_POST['on'] ?? null) ? $_POST['on'] : []; save_setting('docs_rule', in_array($r, ['all', 'login', 'premium'], true) ? $r : 'login'); save_setting('docs_off', implode(',', array_keys(array_diff_key(docs(true), $on)))); logit('দোকানের কাজের নিয়ম বদল'); flash('দোকানের কাজের নিয়ম সেভ হয়েছে।'); }
elseif ($do === 'tools') { $r = post('tools_rule'); $on = is_array($_POST['on'] ?? null) ? $_POST['on'] : []; save_setting('tools_rule', isset(TOOL_RULES[$r]) ? $r : 'login'); save_setting('tools_free', (string)post_int('tools_free', 0, 100000)); save_setting('tools_off', implode(',', array_keys(array_diff_key(TOOLS, $on)))); logit('টুলসের নিয়ম বদল'); flash('টুলসের নিয়ম সেভ হয়েছে।'); }
elseif ($do === 'backup') {
  if (tried('login', $A['login'] . '|' . ip(), 900) >= 8 || !password_verify(raw_post('pass'), $A['pass'])) { attempt('login', $A['login'] . '|' . ip()); flash('পাসওয়ার্ড মেলেনি, ব্যাকআপ নামানো হয়নি।', true); }
  else { logit('ডেটাবেজ ব্যাকআপ নামানো'); require dirname(__DIR__, 2) . '/inc/backup.php'; dump_db(); exit; }
}
elseif ($do === 'shop_start') { if (!isset($_POST['saved'])) flash('আগে ব্যাকআপ নামিয়ে টিক দিন।', true); else { migrate_shop(); if (setting('shop_secret') === '') { save_setting('shop_secret', bin2hex(random_bytes(32))); settings(true); } if (!store_ready()) flash('ফাইল রাখার ফোল্ডার তৈরি করা গেল না: ' . store_dir() . '। ফোল্ডারটি হাতে বানিয়ে আবার চালু করুন।', true); else { $up = shop_old(); save_setting('shop_ver', (string)SHOP_VER); save_setting('shop_on', '1'); logit($up ? 'QR অর্ডারের ডেটাবেজ আপডেট' : 'QR প্রিন্ট অর্ডার চালু'); flash($up ? 'আপডেট হয়েছে, QR অর্ডার আবার চলছে।' : 'QR প্রিন্ট অর্ডার চালু হয়েছে।'); } } }
elseif ($do === 'shop_stop') { save_setting('shop_on', '0'); logit('QR প্রিন্ট অর্ডার বন্ধ'); flash('বন্ধ হয়েছে। কোনো তথ্য মোছা হয়নি, আবার চালু করলে সব আগের মতো পাবেন।'); }
elseif ($do === 'shop_rules') { $r = post('shop_rule'); save_setting('shop_rule', $r === 'premium' ? $r : 'login'); save_setting('shop_counter', isset($_POST['shop_counter']) ? '1' : '0'); save_setting('shop_file_mb', (string)post_int('shop_file_mb', 1, 100)); save_setting('shop_files', (string)post_int('shop_files', 1, 30)); save_setting('shop_space_mb', (string)post_int('shop_space_mb', 50, 50000)); logit('দোকানের সীমা বদল'); flash('দোকানের নিয়ম সেভ হয়েছে।'); }
elseif ($do === 'shop_clean') { $x = clean_all('manual'); flash('মেয়াদ শেষের ' . bn($x['files']) . 'টি ফাইল মোছা হয়েছে।'); }
elseif ($do === 'auto') { save_setting('auto_on', isset($_POST['auto_on']) ? '1' : '0'); save_setting('auto_max', (string)post_int('auto_max', 0, 10000000)); logit('অটো ভেরিফাই ' . (isset($_POST['auto_on']) ? 'চালু' : 'বন্ধ')); flash('অটো ভেরিফাইয়ের নিয়ম সেভ হয়েছে।'); }
elseif ($do === 'dev_add') {
  $s = bin2hex(random_bytes(32)); q('INSERT INTO devices (name, secret, created_at) VALUES (?, ?, ?)', [$n = post('name', 60) ?: 'পেমেন্ট ফোন', $s, now()]);
  $_SESSION['pair'] = rtrim(strtr(base64_encode(site_url() . "\n" . db()->lastInsertId() . "\n" . $s), '+/', '-_'), '='); logit("ফোন যোগ: $n"); $back .= '#pair';
}
elseif ($do === 'dev_del') { q('DELETE FROM devices WHERE id = ?', [(int)post('id')]); logit('ফোন সরানো'); flash('ফোনটি সরানো হয়েছে, সেটি আর SMS পাঠাতে পারবে না।'); }
elseif ($do === 'sms_close') { q("UPDATE incoming SET status = 'closed' WHERE id = ? AND status <> 'matched'", [(int)post('id')]); logit('SMS দেখা হয়েছে: ' . (int)post('id')); }
elseif ($do === 'sms_test') { $_SESSION['smstest'] = [post('from', 40), post('body', 1000)]; $back .= '#test'; }
elseif ($do === 'msg_seen') { q('UPDATE messages SET seen = 1 WHERE id = ?', [(int)post('id')]); }
elseif ($do === 'msg_del') { q('DELETE FROM messages WHERE id = ?', [(int)post('id')]); logit('বার্তা মুছেছেন'); flash('বার্তা মোছা হয়েছে।'); }
elseif ($do === 'site') { save_setting('site_name', post('site_name', 60) ?: DEFAULTS['site_name']); save_setting('notice', post('notice', 300)); save_setting('contact', post('contact', 120)); save_setting('signup', isset($_POST['signup']) ? '1' : '0'); save_setting('signup_per_ip', (string)post_int('signup_per_ip', 0, 10000)); logit('সাইটের সেটিংস বদল'); flash('সাইটের সেটিংস সেভ হয়েছে।'); }
elseif ($T && $do === 'limit') { $v = post('free_limit', 10); q('UPDATE users SET free_limit = ?, note = ? WHERE id = ?', [$v === '' ? null : post_int('free_limit', 0, 100000), post('note', 500), $uid]); logit("ফ্রি সীমা বদল: $who, " . ($v === '' ? 'সাধারণ' : $v)); flash('সেভ হয়েছে।'); }
elseif ($T && $do === 'bonus') { $n = post_int('n', -100000, 100000); q('UPDATE users SET bonus = GREATEST(0, bonus + ?) WHERE id = ?', [$n, $uid]); logit("বাড়তি কার্ড $n: $who"); flash('বাড়তি কার্ড হালনাগাদ হয়েছে।'); }
elseif ($T && $do === 'premium') { $d = post_int('days', 1, 36500); $c = post_int('cards', 0, 1000000); tx(fn() => grant($uid, 'অ্যাডমিনের দেওয়া', $d, $c)); logit("প্রিমিয়াম $d দিন: $who"); flash('প্রিমিয়াম চালু হয়েছে।'); }
elseif ($T && $do === 'premium_end') { q('UPDATE users SET premium_until = NULL WHERE id = ?', [$uid]); logit("প্রিমিয়াম বন্ধ: $who"); flash('প্রিমিয়াম বন্ধ হয়েছে।'); }
elseif ($T && $do === 'pass') { $n = ''; $s = 'abcdefghjkmnpqrstuvwxyz23456789'; for ($i = 0; $i < 10; $i++) $n .= $s[random_int(0, strlen($s) - 1)]; q('UPDATE users SET pass = ? WHERE id = ?', [password_hash($n, PASSWORD_DEFAULT), $uid]); logit("নতুন পাসওয়ার্ড: $who"); flash("নতুন পাসওয়ার্ড: $n । এটি একবারই দেখাবে, ইউজারকে জানান।"); }
elseif ($T && ($do === 'block' || $do === 'role')) {
  if ($uid === (int)$A['id']) flash('নিজের অ্যাকাউন্টে এটি করা যায় না।', true);
  elseif ($do === 'block') { $b = $T['status'] === 'active'; q('UPDATE users SET status = ? WHERE id = ?', [$b ? 'blocked' : 'active', $uid]); logit(($b ? 'ব্লক: ' : 'ব্লক খোলা: ') . $who); flash($b ? 'অ্যাকাউন্ট ব্লক হয়েছে।' : 'অ্যাকাউন্ট আবার চালু।'); }
  else { $r = $T['role'] === 'admin' ? 'user' : 'admin'; q('UPDATE users SET role = ? WHERE id = ?', [$r, $uid]); logit(($r === 'admin' ? 'অ্যাডমিন করা: ' : 'অ্যাডমিন থেকে সরানো: ') . $who); flash('দায়িত্ব বদলেছে।'); }
}
go($back);
