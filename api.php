<?php
/* কার্ড নামানোর অনুমতি এবং প্রতিষ্ঠানের তথ্য সেভ */
require __DIR__ . '/inc/lib.php';
header('Content-Type: application/json; charset=utf-8');
$out = function (array $a) { echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; };
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); $out(['ok' => false, 'why' => 'method']); }
if (!csrf_ok()) $out(['ok' => false, 'why' => 'stale']);
$u = me(); if (in_array(post('do'), ['doc', 'doc_save'], true)) $out(doc_api(post('do'), $u));
if (strpos(post('do'), 'order_') === 0) $out(order_api(post('do')));
if (strpos(post('do'), 'shop_') === 0 || strpos(post('do'), 'job_') === 0) $out($u ? shop_api(post('do'), $u) : ['ok' => false, 'why' => 'login']);
if (post('do') === 'tool') $out(tool_use($u, post('id', 30)));
if (!$u) $out(['ok' => false, 'why' => 'login']);
if (post('do') === 'orders') { $r = []; foreach (rows("SELECT id FROM orders WHERE user_id = ? AND status = 'pending'", [$u['id']]) as $o) $r[] = [(int)$o['id'], match_order((int)$o['id'])]; $out(['ok' => true, 'orders' => $r]); }
if (post('do') === 'brand') { $d = pick(raw_post('data'), BRAND_KEYS); $out(['ok' => $d !== null && save_brand((int)$u['id'], $d, isset($_POST['logo']) ? raw_post('logo') : null)]); }
$t = post('title', 400); if ($t === '') $out(['ok' => false, 'why' => 'title']);
$r = spend((int)$u['id'], $t, post('tpl', 30), pick(raw_post('data'), CARD_KEYS));
$out(['ok' => $r['ok'], 'why' => $r['why'] ?? '', 'again' => $r['again'] ?? false, 'left' => $r['q']['left'], 'premium' => $r['q']['premium']]);
