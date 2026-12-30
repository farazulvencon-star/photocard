<?php
define('IN_ADMIN', true);
require dirname(__DIR__) . '/inc/lib.php';
$A = me(); if (!$A) go('../login.php'); if ($A['role'] !== 'admin') { http_response_code(403); exit('এই পেজ শুধু অ্যাডমিনের জন্য।'); }
const PAGES = ['home' => 'সারাংশ', 'orders' => 'পেমেন্ট', 'users' => 'ইউজার', 'auto' => 'অটো ভেরিফাই', 'pricing' => 'দাম ও সীমা', 'templates' => 'টেমপ্লেট', 'docs' => 'দোকানের কাজ', 'tools' => 'টুলস', 'shops' => 'দোকান', 'messages' => 'বার্তা', 'site' => 'সাইট'];
function logit(string $s): void { global $A; q('INSERT INTO logs (admin_id, action, created_at) VALUES (?, ?, ?)', [$A['id'], mb_substr($s, 0, 300), now()]); }
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : 'home'; if (!isset(PAGES[$p]) && $p !== 'user') $p = 'home';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { need_csrf(); require __DIR__ . '/pages/actions.php'; }
$pending = (int)val("SELECT COUNT(*) FROM orders WHERE status = 'pending'"); need_messages(); $unread = (int)val('SELECT COUNT(*) FROM messages WHERE seen = 0'); $f = flash(); $late = setting('auto_on') === '1' && !phone_ok(); $odd = (int)val("SELECT COUNT(*) FROM incoming WHERE status IN ('unread', 'suspect')");
?><!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title><?= e(PAGES[$p] ?? 'ইউজার') ?> | অ্যাডমিন</title><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" href="../img/icon.svg" type="image/svg+xml"><link rel="stylesheet" href="../<?= v('css/fonts.css') ?>"><link rel="stylesheet" href="../<?= v('css/base.css') ?>"><link rel="stylesheet" href="../<?= v('css/account.css') ?>"><link rel="stylesheet" href="../<?= v('css/admin.css') ?>"></head><body>
<header class="top"><a class="brand" href="./">অ্যাডমিন</a><div class="me"><a href="../">সাইট</a><a href="../account.php">পাসওয়ার্ড</a><form method="post" action="../logout.php"><?= csrf_field() ?><button class="plain">লগআউট</button></form></div></header>
<nav class="tabs" aria-label="অ্যাডমিনের অংশ"><?php foreach (PAGES as $k => $n): $cur = $p === $k || ($p === 'user' && $k === 'users'); ?><a href="?p=<?= $k ?>"<?= $cur ? ' aria-current="page"' : '' ?>><?= $n ?><?php if ($k === 'orders' && $pending): ?> <b class="dot"><?= bn($pending) ?></b><?php elseif ($k === 'messages' && $unread): ?> <b class="dot"><?= bn($unread) ?></b><?php elseif ($k === 'auto' && ($late || $odd)): ?> <b class="dot">!</b><?php endif ?></a><?php endforeach ?></nav>
<main class="page wide"><?php if ($f): ?><p class="flash<?= $f[1] ? ' bad' : '' ?>" role="status"><?= e($f[0]) ?></p><?php endif; require __DIR__ . "/pages/$p.php"; ?></main>
<script>for(const a of document.querySelectorAll('.tabs [aria-current]'))a.scrollIntoView({inline:'center',block:'nearest'});for(const f of document.querySelectorAll('form[data-ask]'))f.addEventListener('submit',e=>{if(!confirm(f.dataset.ask))e.preventDefault()})</script>
</body></html>
