<?php
/* আমাদের অ্যান্ড্রয়েড অ্যাপ এখানে টাকা আসার SMS পাঠায়। প্রতিটি অনুরোধে গোপন চাবির স্বাক্ষর থাকতে হয়। */
define('NO_SESSION', true);
require __DIR__ . '/inc/lib.php';
header('Content-Type: application/json; charset=utf-8');
$out = function (int $code, array $a) { http_response_code($code); echo json_encode($a + ['time' => time()]); exit; };
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $out(405, ['ok' => false, 'why' => 'method']);
$body = (string)file_get_contents('php://input', false, null, 0, 200001);
$d = row('SELECT * FROM devices WHERE id = ? AND active = 1', [(int)($_SERVER['HTTP_X_DEVICE'] ?? 0)]);
$time = (string)($_SERVER['HTTP_X_TIME'] ?? ''); $sign = (string)($_SERVER['HTTP_X_SIGN'] ?? '');
if (!$d || strlen($body) > 200000 || !hash_equals(hash_hmac('sha256', $time . "\n" . $body, $d['secret']), strtolower($sign))) $out(403, ['ok' => false, 'why' => 'key']);
if (abs(time() - (int)$time) > 600) $out(409, ['ok' => false, 'why' => 'time']); // ফোনের ঘড়ি ভুল হলে অ্যাপ এই time দেখে ঠিক করে নেয়
$j = json_decode($body, true); if (!is_array($j)) $out(400, ['ok' => false, 'why' => 'json']);
q('UPDATE devices SET last_seen = ?, battery = ?, waiting = ? WHERE id = ?', [now(), isset($j['battery']) ? max(0, min(100, (int)$j['battery'])) : null, max(0, (int)($j['waiting'] ?? 0)), $d['id']]);
$done = [];
foreach (array_slice(is_array($j['sms'] ?? null) ? $j['sms'] : [], 0, 20) as $s) {
  if (!is_array($s) || !isset($s['id'], $s['from'], $s['body'], $s['at']) || !is_string($s['from']) || !is_string($s['body'])) continue;
  take_sms((int)$d['id'], $s['from'], mb_substr($s['body'], 0, 1000), (int)$s['at']); $done[] = (int)$s['id'];
}
$out(200, ['ok' => true, 'done' => $done]);
