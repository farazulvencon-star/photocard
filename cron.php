<?php
/* মেয়াদ শেষের ফাইল মোছা। Hostinger-এর hPanel > Advanced > Cron Jobs থেকে ১০ মিনিট পরপর চালান (কমান্ড: অ্যাডমিন > দোকান পেজে লেখা আছে) */
define('NO_SESSION', true); require __DIR__ . '/inc/lib.php'; header('Content-Type: text/plain; charset=utf-8');
if (setting('shop_on') !== '1') exit("off\n"); // আপডেটের অপেক্ষায় থাকলেও ফাইল মোছা চলে
if (PHP_SAPI !== 'cli' && !hash_equals(cron_key(), is_string($_GET['k'] ?? null) ? $_GET['k'] : '')) { http_response_code(403); exit("no\n"); }
foreach (clean_all() as $k => $n) echo "$k: $n\n";
