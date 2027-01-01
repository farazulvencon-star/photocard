<?php
/* দোকান (tenant), সদস্য ও দাম। প্রতিটি অর্ডার, ফাইল ও দাম একটি দোকানের সঙ্গে বাঁধা; সব প্রশ্নে tenant_id থাকে */
const PAPERS = ['a4' => ['এ৪', 'A4', 210, 297], 'legal' => ['লিগ্যাল', 'Legal', 216, 356], 'a3' => ['এ৩', 'A3', 297, 420], 'a5' => ['এ৫', 'A5', 148, 210], '4r' => ['ফটো ৪×৬', 'Photo 4x6', 102, 152]];
const SHOP_OPTS = ['pay_first' => 0, 'keep_wait' => 24, 'keep_done' => 2, 'bkash' => '', 'nagad' => '', 'whatsapp' => '', 'note' => '', 'need_phone' => 0];
const SHOP_VER = 2; // ডেটাবেজ এর চেয়ে পুরোনো হলে আপডেট চালানো পর্যন্ত QR অর্ডার থেমে থাকে
function shop_old(): bool { return setting('shop_on') === '1' && (int)setting('shop_ver') < SHOP_VER; }
function shop_on(): bool { return setting('shop_on') === '1' && !shop_old(); }
/* টেবিল তৈরি হয় শুধু অ্যাডমিন চালু করলে */
function migrate_shop(): void {
  foreach (['001-qr-orders', '002-consent'] as $f) foreach (preg_split('/;\s*\n/', (string)preg_replace('/^--.*$/m', '', (string)file_get_contents(ROOT . "/database/migrations/$f.sql"))) as $s) if (trim($s) !== '')
    try { db()->exec($s); } catch (PDOException $e) { if (($e->errorInfo[1] ?? 0) !== 1060) throw $e; } // ১০৬০: ঘরটি আগেই আছে
}
function shop_allowed(array $u): bool { return shop_on() && (setting('shop_rule') !== 'premium' || $u['role'] === 'admin' || setting('premium_on') !== '1' || is_premium($u)); }
function opts(array $t): array { return array_merge(SHOP_OPTS, array_intersect_key(json_decode($t['opts'], true) ?: [], SHOP_OPTS)); }
function paisa($s): ?int { $s = str_replace([',', '৳', ' '], '', en((string)$s)); return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $s) ? (int)round((float)$s * 100) : null; }
function money(int $p): string { $a = abs($p); return ($p < 0 ? '-' : '') . '৳' . num(intdiv($a, 100)) . ($a % 100 ? bn(rtrim(sprintf('.%02d', $a % 100), '0')) : ''); }
/* এই ইউজারের দোকান; না থাকলে ব্র্যান্ডের নাম দিয়ে তৈরি। পরে একাধিক দোকান হলে শুধু বাছাইটুকু যোগ হবে */
function my_shop(array $u, bool $make = false): ?array {
  $t = row('SELECT t.*, m.role mrole FROM tenant_members m JOIN tenants t ON t.id = m.tenant_id WHERE m.user_id = ? AND m.active = 1 ORDER BY t.id LIMIT 1', [$u['id']]); if ($t || !$make) return $t;
  $b = brand((int)$u['id']); $name = trim((string)($b['data']['name'] ?? '')) ?: $u['name']; $ph = preg_match('/^01\d{9}$/', $u['login']) ? $u['login'] : '';
  tx(function () use ($u, $name, $ph) { q('SELECT id FROM users WHERE id = ? FOR UPDATE', [$u['id']]); if (val('SELECT 1 FROM tenant_members WHERE user_id = ?', [$u['id']])) return; for ($i = 0; ; $i++) { $c = shop_code(); if (!val('SELECT 1 FROM tenants WHERE code = ?', [$c])) break; } q("INSERT INTO tenants (owner_id, name, code, phone, opts, created_at) VALUES (?, ?, ?, ?, '{}', ?)", [$u['id'], mb_substr($name, 0, 80), $c, $ph, now()]); $id = (int)db()->lastInsertId(); q("INSERT INTO tenant_members (tenant_id, user_id, role, created_at) VALUES (?, ?, 'owner', ?)", [$id, $u['id'], now()]); });
  return my_shop($u);
}
function shop_code(): string { $a = 'abcdefghjkmnpqrstuvwxyz23456789'; $s = ''; for ($i = 0; $i < 7; $i++) $s .= $a[random_int(0, 30)]; return $s; }
/* গ্রাহকের জন্য: চালু দোকান, যার মালিকও চালু */
function shop_by_code(string $c): ?array { return preg_match('/^[a-z0-9]{6,12}$/', $c) ? row("SELECT t.* FROM tenants t JOIN users u ON u.id = t.owner_id WHERE t.code = ? AND u.status = 'active'", [$c]) : null; }
function shop_link(array $t): string { return site_url() . '/o/' . $t['code']; }
function shop_logo(array $t): string { return (string)(brand((int)$t['owner_id'])['logo'] ?? ''); }
/* দাম: ['print' => [paper => [color => পয়সা]], 'extra' => [id => [নাম, পয়সা]]] */
function prices_of(int $tid): array { $o = ['print' => [], 'extra' => []]; foreach (rows('SELECT * FROM shop_prices WHERE tenant_id = ? ORDER BY sort, id', [$tid]) as $r) if ($r['kind'] === 'print') { if (isset(PAPERS[$r['paper']])) $o['print'][$r['paper']][$r['color']] = (int)$r['price']; } else $o['extra'][(int)$r['id']] = [$r['name'], (int)$r['price']]; $o['print'] = array_replace(array_intersect_key(PAPERS, $o['print']), $o['print']); return $o; }
function bump(int $tid): void { q('UPDATE tenants SET rev = rev + 1 WHERE id = ?', [$tid]); }
function audit(int $tid, string $act, ?int $job = null, ?int $file = null, ?int $uid = null, string $info = ''): void { q('INSERT INTO audit_logs (tenant_id, job_id, file_id, user_id, action, info, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$tid, $job, $file, $uid, $act, mb_substr($info, 0, 700), PHP_SAPI === 'cli' ? '' : ip(), now()]); }
