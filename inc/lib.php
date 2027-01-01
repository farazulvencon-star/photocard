<?php
/* সব পেজের সাধারণ কাজ: ডেটাবেজ, লগইন, কোটা, নিরাপত্তা */
declare(strict_types=1);
date_default_timezone_set('Asia/Dhaka');
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');
define('ROOT', dirname(__DIR__));

$cfgFile = ''; foreach (require __DIR__ . '/where.php' as $f) if (@is_file($f)) { $cfgFile = $f; break; }
if (!$cfgFile) { header('Location: ' . (defined('IN_ADMIN') ? '../' : '') . 'install.php'); exit; }
$CFG = require $cfgFile;

set_exception_handler(function (Throwable $e) {
  error_log((string)$e); if (!headers_sent()) http_response_code(500);
  exit($e instanceof PDOException && $e->getCode() === '42S02' ? 'ডেটাবেজে টেবিল নেই। phpMyAdmin থেকে database/database.sql আপলোড করুন।' : 'সাময়িক সমস্যা হয়েছে। কিছুক্ষণ পর চেষ্টা করুন।');
});

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

if (!defined('NO_SESSION')) {
session_name('fcard');
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
  'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
ini_set('session.use_strict_mode', '1');
session_start();
}

// ---------- ডেটাবেজ ----------
function db(): PDO {
  static $p; global $CFG;
  if (!$p) {
    try {
      $p = new PDO("mysql:host={$CFG['host']};dbname={$CFG['db']};charset=utf8mb4", $CFG['user'], $CFG['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    } catch (PDOException $e) { error_log($e->getMessage()); http_response_code(503); exit('ডেটাবেজে সংযোগ হচ্ছে না। কিছুক্ষণ পর চেষ্টা করুন।'); }
  }
  return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function val(string $sql, array $a = []) { return q($sql, $a)->fetchColumn(); }
function now(): string { return date('Y-m-d H:i:s'); }
function ago(int $sec): string { return date('Y-m-d H:i:s', time() - $sec); }
function tx(callable $f) { db()->beginTransaction(); try { $r = $f(); db()->commit(); return $r; } catch (Throwable $e) { db()->rollBack(); throw $e; } }

// ---------- সেটিংস ----------
const DEFAULTS = [
  'site_name' => 'ফটোকার্ড মেকার', 'notice' => '', 'signup' => '1', 'signup_per_ip' => '10',
  'premium_on' => '1', 'free_limit' => '5', 'free_period' => 'once', 'watermark' => '1',
  'pay_bkash' => '', 'pay_nagad' => '', 'pay_rocket' => '', 'pay_help' => 'নিচের যেকোনো নম্বরে টাকা পাঠিয়ে ফর্মটি পূরণ করুন। যাচাই করে প্রিমিয়াম চালু করা হবে।', 'contact' => '', 'auto_on' => '0', 'auto_max' => '2000', 'tpl_rules' => '{}', 'shop_on' => '0', 'shop_ver' => '1', 'shop_counter' => '1', 'shop_rule' => 'login', 'shop_file_mb' => '25', 'shop_files' => '10', 'shop_space_mb' => '1000', 'shop_secret' => '', 'tools_rule' => 'login', 'tools_free' => '10', 'tools_off' => '', 'docs_rule' => 'login', 'docs_off' => '',
];
function settings(bool $fresh = false): array {
  static $s; if ($s === null || $fresh) { $s = DEFAULTS; foreach (rows('SELECT k, v FROM settings') as $r) $s[$r['k']] = $r['v']; }
  return $s;
}
function setting(string $k): string { return settings()[$k] ?? ''; }
function save_setting(string $k, string $v): void { q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]); }
const PAY = ['pay_bkash' => 'বিকাশ', 'pay_nagad' => 'নগদ', 'pay_rocket' => 'রকেট'];
function pay_methods(): array { $o = []; foreach (PAY as $k => $n) if (setting($k) !== '') $o[$n] = setting($k); return $o; }

// ---------- দেখানো ----------
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function bn($s): string { return strtr((string)$s, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']); }
function en(string $s): string { return strtr($s, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']); }
function num($n): string { $n = (string)(int)$n; // বাংলা রীতিতে কমা: ১২,৩৪,৫৬৭
  if (strlen($n) > 3) { $t = substr($n, -3); $h = substr($n, 0, -3); $n = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $h) . ',' . $t; } return bn($n); }
function taka($n): string { return '৳' . num($n); }
const MONTHS = ['', 'জানুয়ারি','ফেব্রুয়ারি','মার্চ','এপ্রিল','মে','জুন','জুলাই','আগস্ট','সেপ্টেম্বর','অক্টোবর','নভেম্বর','ডিসেম্বর'];
function day(?string $d, bool $time = false): string { if (!$d) return ''; $t = strtotime($d); return bn(date('j', $t)) . ' ' . MONTHS[(int)date('n', $t)] . ' ' . bn(date('Y', $t)) . ($time ? ', ' . bn(date('g:i', $t)) . (date('a', $t) === 'am' ? ' এএম' : ' পিএম') : ''); }
function post(string $k, int $max = 500): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function post_int(string $k, int $min, int $max): int { return max($min, min($max, (int)en(post($k, 20)))); }
function go(string $url): void { header('Location: ' . $url, true, 303); exit; }
function flash(?string $m = null, bool $bad = false): ?array { if ($m !== null) { $_SESSION['flash'] = [$m, $bad]; return null; } $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

// ---------- নিরাপত্তা ----------
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(20)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_ok(): bool { $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? ''; return is_string($t) && hash_equals(csrf(), $t); }
function need_csrf(): void { if (!csrf_ok()) { flash('পেজটি পুরোনো হয়ে গিয়েছিল। আবার চেষ্টা করুন।', true); go($_SERVER['REQUEST_URI'] ?? '.'); } }
function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0'; }
function tried(string $kind, string $who, int $sec): int { return (int)val('SELECT COUNT(*) FROM attempts WHERE kind = ? AND who = ? AND created_at > ?', [$kind, $who, ago($sec)]); }
function attempt(string $kind, string $who): void { q('INSERT INTO attempts (kind, who, created_at) VALUES (?, ?, ?)', [$kind, mb_substr($who, 0, 140), now()]); if (random_int(1, 50) === 1) q('DELETE FROM attempts WHERE created_at < ?', [ago(172800)]); }

// ---------- অ্যাকাউন্ট ----------
// মোবাইল নম্বর এক রকম করে নেয়: +880 1712-345678 → 01712345678; ভুল হলে null
function clean_login(string $s): ?string {
  $s = mb_strtolower(trim(en($s)));
  if (filter_var($s, FILTER_VALIDATE_EMAIL) && strlen($s) <= 120) return $s;
  $n = preg_replace('/[\s\-()]/', '', $s); $n = preg_replace('/^(\+?88)(?=01)/', '', $n);
  return preg_match('/^01[3-9]\d{8}$/', $n) ? $n : null;
}
function pass_mark(array $u): string { return substr(hash('sha256', $u['pass']), 0, 20); }
function sign_in(array $u): void { session_regenerate_id(true); unset($_SESSION['csrf']); $_SESSION['uid'] = (int)$u['id']; $_SESSION['pm'] = pass_mark($u); q('UPDATE users SET last_seen = ? WHERE id = ?', [now(), $u['id']]); }
function sign_out(): void { $_SESSION = []; session_regenerate_id(true); }
function me(): ?array {
  static $done = false, $u = null; if ($done) return $u; $done = true;
  if (empty($_SESSION['uid'])) return null;
  $x = row('SELECT * FROM users WHERE id = ?', [$_SESSION['uid']]);
  // পাসওয়ার্ড বদলালে বা ব্লক হলে পুরোনো লগইন বাতিল
  if (!$x || $x['status'] !== 'active' || !hash_equals(pass_mark($x), $_SESSION['pm'] ?? '')) { unset($_SESSION['uid'], $_SESSION['pm']); return null; }
  return $u = $x;
}
/* লগইন বা নতুন অ্যাকাউন্টের পর কোথায় যাবে; শুধু নিজেদের পেজ, ৩০ মিনিট পর্যন্ত মনে থাকে */
function after_login(array $u): string { $n = $_SESSION['next'] ?? null; unset($_SESSION['next']); return is_array($n) && $n[1] > time() - 1800 && shop_on() ? $n[0] : ($u['role'] === 'admin' ? 'admin/' : 'card.php'); }
function need_user(): array { $u = me(); if (!$u) go('login.php'); return $u; }

// ---------- কার্ডের হিসাব ----------
function period_start(): string { return ['day' => date('Y-m-d 00:00:00'), 'month' => date('Y-m-01 00:00:00')][setting('free_period')] ?? '2000-01-01 00:00:00'; }
function is_premium(array $u): bool { return $u['premium_until'] && $u['premium_until'] > now(); }
/* left: null মানে সীমা নেই; source: পরের কার্ড কোন খাত থেকে যাবে */
function quota(array $u): array {
  $prem = is_premium($u);
  if ($u['role'] === 'admin' || setting('premium_on') !== '1') return ['left' => null, 'source' => 'open', 'premium' => $prem || $u['role'] === 'admin'];
  $pl = 0;
  if ($prem) {
    if (!(int)$u['premium_cards']) return ['left' => null, 'source' => 'premium', 'premium' => true];
    $pl = max(0, (int)$u['premium_cards'] - (int)val("SELECT COUNT(*) FROM cards WHERE user_id = ? AND source = 'premium' AND created_at >= ?", [$u['id'], $u['premium_from']]));
  }
  $lim = $u['free_limit'] === null ? (int)setting('free_limit') : (int)$u['free_limit'];
  $fl = max(0, $lim - (int)val("SELECT COUNT(*) FROM cards WHERE user_id = ? AND source = 'free' AND created_at >= ?", [$u['id'], period_start()]));
  $b = max(0, (int)$u['bonus']);
  return ['left' => $pl + $fl + $b, 'source' => $pl ? 'premium' : ($fl ? 'free' : ($b ? 'bonus' : null)), 'premium' => $prem];
}
// ---------- প্রতিষ্ঠানের তথ্য ও কার্ডের লেখা ----------
const BRAND_KEYS = ['name' => 40, 'web' => 40, 'facebook' => 40, 'youtube' => 40, 'instagram' => 40, 'x' => 40, 'tiktok' => 40, 'primary' => 7, 'accent' => 7, 'font' => 40, 'cta' => 34];
const CARD_KEYS = ['title' => 220, 'sub' => 140, 'tag' => 30, 'date' => 10, 'url' => 500, 'number' => 16, 'person' => 60, 'role' => 80, 'credit' => 50, 'cta' => 34, 'primary' => 7, 'accent' => 7, 'font' => 40, 'tpl' => 30, 'size' => 1, 'scale' => 5, 'showDate' => 1, 'qr' => 1];
/* ব্রাউজার থেকে আসা JSON-এর শুধু চেনা ঘরগুলো নেয় */
function pick(string $json, array $keys): ?array {
  if (strlen($json) > 20000 || !is_array($d = json_decode($json, true))) return null;
  $o = []; foreach ($keys as $k => $n) if (isset($d[$k]) && is_scalar($d[$k])) $o[$k] = mb_substr(is_bool($d[$k]) ? ($d[$k] ? '1' : '') : (string)$d[$k], 0, $n);
  foreach (['primary', 'accent'] as $k) if (isset($o[$k]) && !preg_match('/^#[0-9a-f]{6}$/i', $o[$k])) unset($o[$k]);
  return $o;
}
function raw_post(string $k): string { return is_string($_POST[$k] ?? null) ? $_POST[$k] : ''; }
function brand(int $uid): ?array { $b = row('SELECT data, logo FROM brands WHERE user_id = ?', [$uid]); return $b ? ['data' => json_decode($b['data'], true) ?: [], 'logo' => $b['logo']] : null; }
/* $logo: null মানে লোগো বদলায়নি, '' মানে সরানো হয়েছে */
function save_brand(int $uid, array $d, ?string $logo): bool {
  if ($logo !== null && $logo !== '' && (strlen($logo) > 1500000 || !preg_match('#^data:image/(png|jpeg|webp);base64,[A-Za-z0-9+/]+=*$#', $logo))) return false;
  q('INSERT INTO brands (user_id, data, logo, updated_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)' . ($logo !== null ? ', logo = VALUES(logo)' : ''), [$uid, json_encode($d, JSON_UNESCAPED_UNICODE), $logo ?: null, now()]);
  return true;
}
function title_hash(string $t): string { return hash('sha256', preg_replace('/\s+/u', ' ', trim(str_replace('*', '', $t)))); }
function tpl_rule(string $id): string { static $r; $r ??= json_decode(setting('tpl_rules'), true) ?: []; return $r[$id] ?? 'all'; }
/* টেমপ্লেটের তালিকা JS ফাইল থেকেই পড়া হয়, তাই নতুন টেমপ্লেট নিজে থেকেই অ্যাডমিনে আসে */
const TPL_CATS = ['fb' => 'ফেসবুক', 'news' => 'খবর', 'breaking' => 'ব্রেকিং', 'quote' => 'উক্তি', 'feature' => 'ফিচার', 'number' => 'সংখ্যা', 'duo' => 'দুই ছবি', 'text' => 'শুধু লেখা'];
function template_cats(): array { static $o; if ($o !== null) return $o; $o = []; foreach (['templates-fb.js', 'templates.js', 'templates-more.js'] as $f) { preg_match_all("/\{ id: '([a-z0-9_-]+)', name: '[^']+', cat: '([a-z]+)'/u", (string)@file_get_contents(ROOT . '/js/' . $f), $m, PREG_SET_ORDER); foreach ($m as $x) $o[$x[1]] = $x[2]; } return $o; }
function templates(): array {
  static $o; if ($o !== null) return $o; $o = []; foreach (['templates-fb.js', 'templates.js', 'templates-more.js'] as $f) { preg_match_all("/\{ id: '([a-z0-9_-]+)', name: '([^']+)'/u", (string)@file_get_contents(ROOT . '/js/' . $f), $m, PREG_SET_ORDER); foreach ($m as $x) $o[$x[1]] = $x[2]; }
  return $o;
}
/* একটি কার্ড খরচ করে। একই শিরোনাম ২৪ ঘণ্টার মধ্যে আবার নামালে (অন্য মাপ বা টেমপ্লেটেও) নতুন করে গোনা হয় না। */
function spend(int $uid, string $title, string $tpl, ?array $data = null): array {
  return tx(function () use ($uid, $title, $tpl, $data) {
    $j = $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;
    $u = row('SELECT * FROM users WHERE id = ? FOR UPDATE', [$uid]); // একসঙ্গে দুই অনুরোধ এলেও সীমা পার হবে না
    $q = quota($u); $rule = tpl_rule($tpl);
    if (!isset(templates()[$tpl]) || ($rule === 'off' && $u['role'] !== 'admin')) return ['ok' => false, 'why' => 'tpl', 'q' => $q];
    if ($rule === 'premium' && !$q['premium'] && setting('premium_on') === '1') return ['ok' => false, 'why' => 'premium', 'q' => $q];
    $h = title_hash($title);
    if ($old = val('SELECT id FROM cards WHERE user_id = ? AND hash = ? AND created_at > ? ORDER BY id DESC LIMIT 1', [$uid, $h, ago(86400)])) { if ($j) q('UPDATE cards SET data = ?, tpl = ? WHERE id = ?', [$j, $tpl, $old]); return ['ok' => true, 'again' => true, 'q' => $q]; }
    if (!$q['source']) return ['ok' => false, 'why' => 'limit', 'q' => $q];
    q('INSERT INTO cards (user_id, title, hash, tpl, source, data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$uid, mb_substr(str_replace('*', '', $title), 0, 240), $h, $tpl, $q['source'], $j, now()]);
    if ($q['source'] === 'bonus') q('UPDATE users SET bonus = bonus - 1 WHERE id = ? AND bonus > 0', [$uid]);
    return ['ok' => true, 'q' => quota(row('SELECT * FROM users WHERE id = ?', [$uid]))];
  });
}
/* প্রিমিয়াম দেয় বা বাড়ায়। মেয়াদ থাকলে দিন যোগ হয়, আগের বাকি কার্ডও থাকে। cards = 0 মানে সীমা নেই */
function grant(int $uid, string $plan, int $days, int $cards): void {
  $u = row('SELECT * FROM users WHERE id = ? FOR UPDATE', [$uid]); $active = is_premium($u);
  if ($cards && $active && (int)$u['premium_cards']) $cards += max(0, (int)$u['premium_cards'] - (int)val("SELECT COUNT(*) FROM cards WHERE user_id = ? AND source = 'premium' AND created_at >= ?", [$uid, $u['premium_from']]));
  $until = date('Y-m-d H:i:s', ($active ? strtotime($u['premium_until']) : time()) + $days * 86400);
  // এই মুহূর্তের আগের কার্ড যেন নতুন হিসাবে না আসে
  q("UPDATE cards SET source = 'old' WHERE user_id = ? AND source = 'premium'", [$uid]);
  q('UPDATE users SET premium_from = ?, premium_until = ?, premium_cards = ?, plan_name = ? WHERE id = ?', [now(), $until, $cards, $plan, $uid]);
}

require __DIR__ . '/pay.php';
require __DIR__ . '/parts.php';
require __DIR__ . '/docs.php';
require __DIR__ . '/tools.php';
require __DIR__ . '/tiles.php';
foreach (['tenant', 'store', 'jobs'] as $x) require __DIR__ . "/$x.php"; unset($x);

// ---------- পেজের খোলস ----------
function v(string $f): string { return $f . '?v=' . (@filemtime(ROOT . '/' . $f) ?: 1); } // ফাইল বদলালে ব্রাউজার নতুনটি নেয়
function head(string $title, array $css, string $desc = ''): void { ?><!DOCTYPE html>
<html lang="bn"><head><meta charset="utf-8"><?php if (!empty($GLOBALS['BASE'])): ?><base href="<?= e($GLOBALS['BASE']) ?>"><?php endif ?><title><?= e($title) ?></title><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#ffffff">
<?php if ($desc): ?><meta name="description" content="<?= e($desc) ?>"><meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>"><meta property="og:type" content="website"><meta property="og:image" content="<?= e(site_url()) ?>/img/share.png">
<?php endif ?><link rel="icon" href="<?= v('img/icon.svg') ?>" type="image/svg+xml"><link rel="apple-touch-icon" href="img/icon-192.png"><link rel="manifest" href="manifest.php"><script>/* স্প্ল্যাশ একবার ব্রাউজার খুললে একবারই */try{sessionStorage.seen?document.documentElement.classList.add('seen'):sessionStorage.seen=1}catch{document.documentElement.classList.add('seen')}</script><link rel="stylesheet" href="<?= v('css/fonts.css') ?>"><link rel="stylesheet" href="<?= v('css/base.css') ?>"><?php foreach ($css as $c): ?><link rel="stylesheet" href="<?= v("css/$c.css") ?>"><?php endforeach ?></head>
<?php }
/* সব পেজের একই মাথা। অ্যাডমিন প্যানেলের কোনো লিংক সাইটে দেখানো হয় না। */
function site_header(string $on = ''): void { $u = me(); $L = ['photocard' => 'ফটোকার্ড', 'docs' => 'দোকানের কাজ', 'tools' => 'টুলস', 'templates' => 'টেমপ্লেট', 'pricing' => 'দাম', 'help' => 'সাহায্য', 'contact' => 'যোগাযোগ']; ?>
<?php if ($on === 'home' || $on === 'card'): ?><div class="splash" aria-hidden="true"><svg viewBox="0 0 120 120" width="112" height="112"><defs><clipPath id="sc"><rect x="14" y="14" width="92" height="92" rx="16"/></clipPath></defs><rect class="s1" x="14" y="14" width="92" height="92" rx="16"/><g clip-path="url(#sc)"><circle class="s2" cx="44" cy="40" r="9"/><path class="s3" d="M8 78 38 54l16 13 26-29 34 36v40H8z"/><rect class="s4" x="14" y="76" width="92" height="30"/></g><path class="s5" d="M28 86h64"/><path class="s6" d="M28 96h40"/></svg><b><?= e(setting('site_name')) ?></b></div><?php endif ?>
<?php if (setting('notice') !== ''): ?><p class="notice"><?= e(setting('notice')) ?></p><?php endif ?>
<header class="top"><a class="brand" href="index.php"><img src="<?= v('img/icon.svg') ?>" width="30" height="30" alt=""><?= e(setting('site_name')) ?></a>
<nav class="links" aria-label="সাইটের অংশ"><?php foreach ($L as $h => $t): ?><a href="<?= $h ?>.php"<?= $on === $h ? ' aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach ?></nav>
<div class="me"><?php if ($u): $sh = shop_on() && my_shop($u); if ($sh): ?><a class="msh" href="shop-home.php">আমার দোকান</a><?php endif ?><a id="mine" href="account.php"<?= $on === 'account' ? ' aria-current="page"' : '' ?>>আমার অ্যাকাউন্ট</a><?php if ($on === 'account'): ?><form method="post" action="logout.php"><?= csrf_field() ?><button class="plain">লগআউট</button></form><?php endif; if (in_array($on, ['photocard', 'templates'], true)): ?><a class="go" href="card.php">কার্ড বানান</a><?php endif; else: ?><a href="login.php"<?= $on === 'login' ? ' aria-current="page"' : '' ?>>লগইন</a><?php if (setting('signup') === '1'): ?><a class="go" href="register.php">অ্যাকাউন্ট খুলুন</a><?php endif; endif ?><details class="menu"><summary aria-label="মেনু"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary><nav aria-label="মেনু"><?php if (!empty($sh)): ?><a href="shop-home.php">আমার দোকান</a><?php endif ?><?php foreach ($L as $h => $t): ?><a href="<?= $h ?>.php"><?= $t ?></a><?php endforeach ?></nav></details></div></header>
<?php }
function site_footer(): void { ?><footer class="foot"><div><b><?= e(setting('site_name')) ?></b><p>ফটোকার্ড, দোকানের কাগজ, PDF আর ছবির কাজ এক জায়গায়।</p></div>
<nav aria-label="আরও"><a href="photocard.php">ফটোকার্ড</a><a href="docs.php">দোকানের কাজ</a><a href="tools.php">টুলস</a><?php if (shop_on()): ?><a href="qr-order.php">দোকানের QR অর্ডার</a><?php endif ?><a href="templates.php">টেমপ্লেট</a><a href="pricing.php">দাম</a><a href="help.php">সাহায্য</a><a href="about.php">আমাদের সম্পর্কে</a><a href="contact.php">যোগাযোগ</a><a href="policy.php">শর্ত ও গোপনীয়তা</a></nav>
<?php if (setting('contact')): ?><p>যোগাযোগ<br><b><?= e(setting('contact')) ?></b></p><?php endif ?></footer><?php }
function page_top(string $title, string $h1 = '', string $on = ''): void {
  $f = flash(); head($title . ' | ' . setting('site_name'), ['account']); echo '<body>'; site_header($on); ?>
<main class="page"><h1><?= e($h1 ?: $title) ?></h1><?php if ($f): ?><p class="flash<?= $f[1] ? ' bad' : '' ?>" role="status"><?= e($f[0]) ?></p><?php endif;
}
function page_end(): void { echo '</main>'; site_footer(); echo '</body></html>'; }
