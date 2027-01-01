<?php
/* গ্রাহকের ফাইল শুধু ওই দোকানের লগইন করা সদস্যকে দেয়। প্রতিবার কে কেন খুলল তা লেখা থাকে */
require __DIR__ . '/inc/lib.php';
$no = function (int $c, string $m) { http_response_code($c); header('Content-Type: text/plain; charset=utf-8'); exit($m); };
$u = me(); if (!$u) $no(401, 'লগইন করুন'); if (!shop_allowed($u)) $no(403, 'অনুমতি নেই'); $t = my_shop($u); if (!$t) $no(404, 'ফাইল নেই');
$do = is_string($_GET['do'] ?? null) ? $_GET['do'] : ''; if (!in_array($do, ['view', 'print', 'download'], true)) $no(400, 'ভুল অনুরোধ');
$f = row('SELECT f.*, j.paid, j.total, j.status, j.ask FROM job_files f JOIN jobs j ON j.id = f.job_id WHERE f.id = ? AND f.tenant_id = ? AND f.ok = 1', [(int)($_GET['id'] ?? 0), $t['id']]); if (!$f || $f['status'] === 'draft') $no(404, 'ফাইল নেই');
if ($f['deleted_at'] || $f['delete_after'] <= now()) $no(410, 'ফাইলটি মুছে গেছে'); if ($do === 'print' && $f['ask'] !== null) $no(409, 'গ্রাহকের সম্মতি আসেনি'); if ($do !== 'view' && opts($t)['pay_first'] && (int)$f['paid'] < (int)$f['total']) $no(402, 'আগে টাকা নিন');
session_write_close(); audit((int)$t['id'], $do, (int)$f['job_id'], (int)$f['id'], (int)$u['id'], $f['name']);
header('Content-Type: application/octet-stream'); header('Content-Length: ' . $f['size']); header("Content-Security-Policy: default-src 'none'; sandbox"); header('Cross-Origin-Resource-Policy: same-origin'); header("Content-Disposition: attachment; filename=\"file.{$f['ext']}\"; filename*=UTF-8''" . rawurlencode(preg_replace('/\.[^.]*$/u', '', $f['name']) . '.' . $f['ext']));
for ($i = 0; $i < (int)$f['parts']; $i++) { $p = get_part($f['disk'], $i); if ($p === null) { error_log('part missing ' . $f['id']); exit; } echo $p; flush(); }
