<?php
/* দোকানের কাজ: কাগজের তালিকা, নিয়ম ও জমা রাখা */
const DOC_CATS = ['app' => 'আবেদন', 'stamp' => 'স্ট্যাম্প ও চুক্তি', 'cv' => 'সিভি ও ফরম', 'shop' => 'দোকানের কাগজ', 'photo' => 'ছবি ও প্রিন্ট'];
const DOC_TOOLS = ['photo' => ['পাসপোর্ট ছবির শিট', 'photo', 'ছবি প্রিন্ট স্ট্যাম্প সাইজ passport photo print'], 'nid' => ['এনআইডি দুই পাশ এক পাতায়', 'photo', 'আইডি কার্ড ফটোকপি প্রিন্ট nid id card print']];
const DOC_POP = ['chakri', 'cv-bangla', 'taka-dhar', 'bari-vara', 'gd', 'photo', 'chairman', 'nid'];
const DOC_KEEP = 500;
/* তালিকা docs-data.js থেকেই পড়া হয়, তাই নতুন কাগজ নিজে থেকেই সব জায়গায় আসে: id => [নাম, বিভাগ, খোঁজার শব্দ] */
function docs(bool $all = false): array {
  static $o; if ($o === null) { $o = []; preg_match_all("/\{ id: '([a-z0-9-]+)', name: '([^']+)', cat: '([a-z]+)', find: '([^']*)'/u", (string)@file_get_contents(ROOT . '/js/docs-data.js'), $m, PREG_SET_ORDER); foreach ($m as $x) $o[$x[1]] = [$x[2], $x[3], $x[4]]; $o += DOC_TOOLS; }
  return $all ? $o : array_diff_key($o, array_flip(docs_off()));
}
function docs_off(): array { return array_filter(explode(',', setting('docs_off'))); }
function doc_link(string $id): string { return isset(DOC_TOOLS[$id]) ? 'photo.php' . ($id === 'nid' ? '?m=nid' : '') : 'doc.php?d=' . $id; }
/* আগের ডেটাবেজেও SQL আবার না তুলেই চলে */
function need_docs(): void {
  db()->exec("CREATE TABLE IF NOT EXISTS `docs` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `user_id` INT UNSIGNED NOT NULL, `doc` VARCHAR(30) NOT NULL, `title` VARCHAR(120) NOT NULL DEFAULT '', `data` MEDIUMTEXT NOT NULL, `updated_at` DATETIME NOT NULL, KEY `user_time` (`user_id`, `updated_at`), CONSTRAINT `fk_docs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  db()->exec("CREATE TABLE IF NOT EXISTS `doc_uses` (`doc` VARCHAR(30) NOT NULL, `day` DATE NOT NULL, `n` INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (`doc`, `day`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
/* ছাপার অনুমতি; '' মানে হ্যাঁ, নইলে কারণ */
function doc_gate(?array $u, string $id): string {
  $admin = $u && $u['role'] === 'admin'; if (!isset(docs($admin)[$id])) return 'off'; $r = setting('docs_rule');
  if ($r === 'all' || $admin) return ''; if (!$u) return 'login';
  return $r === 'premium' && setting('premium_on') === '1' && !is_premium($u) ? 'premium' : '';
}
function doc_api(string $do, ?array $u): array {
  need_docs(); $id = post('id', 30); $why = doc_gate($u, $id);
  if ($do === 'doc') { if ($why === '') q('INSERT INTO doc_uses (doc, day, n) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE n = n + 1', [$id, date('Y-m-d')]); return ['ok' => $why === '', 'why' => $why]; }
  if (!$u) return ['ok' => false, 'why' => 'login']; if (!isset(docs(true)[$id])) return ['ok' => false, 'why' => 'off'];
  $j = raw_post('data'); $d = strlen($j) <= 900000 ? json_decode($j, true, 12) : null; if (!is_array($d) || !is_array($d['v'] ?? null)) return ['ok' => false, 'why' => 'big'];
  $j = json_encode(['v' => (object)$d['v'], 'edits' => (object)(is_array($d['edits'] ?? null) ? $d['edits'] : [])], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); $t = post('title', 120); $sid = (int)post('sid');
  if ($sid && val('SELECT 1 FROM docs WHERE id = ? AND user_id = ? AND doc = ?', [$sid, $u['id'], $id])) q('UPDATE docs SET title = ?, data = ?, updated_at = ? WHERE id = ? AND user_id = ?', [$t, $j, now(), $sid, $u['id']]);
  else { if ((int)val('SELECT COUNT(*) FROM docs WHERE user_id = ?', [$u['id']]) >= DOC_KEEP) return ['ok' => false, 'why' => 'full']; q('INSERT INTO docs (user_id, doc, title, data, updated_at) VALUES (?, ?, ?, ?, ?)', [$u['id'], $id, $t, $j, now()]); $sid = (int)db()->lastInsertId(); }
  return ['ok' => true, 'sid' => $sid];
}
/* জমা রাখা কাগজ থেকে আগের গ্রাহকদের নাম-ঠিকানা */
function doc_people(int $uid): array {
  $o = []; foreach (rows('SELECT data FROM docs WHERE user_id = ? ORDER BY updated_at DESC LIMIT 200', [$uid]) as $r) { $v = json_decode($r['data'], true)['v'] ?? [];
    foreach (['a_', 'b_'] as $p) { $x = []; foreach (['name', 'father', 'mother', 'vill', 'post', 'upa', 'dist', 'mob', 'nid', 'dob', 'rel', 'job'] as $k) if (is_string($v[$p . $k] ?? null) && $v[$p . $k] !== '') $x[$k] = $v[$p . $k]; if (count($x) > 2 && isset($x['name'])) $o[$x['name'] . '|' . ($x['father'] ?? '')] ??= $x; } }
  return array_values($o);
}
function doc_scripts(): void { foreach (['docs-data', 'mini'] as $j) echo '<script src="' . v("js/$j.js") . '"></script>'; }
function doc_thumb(string $id): void { if ($id === 'photo'): ?><span class="mini tool"><svg viewBox="0 0 100 126" aria-hidden="true"><?php for ($i = 0; $i < 12; $i++): $x = 9 + ($i % 4) * 21; $y = 10 + intdiv($i, 4) * 26; ?><g transform="translate(<?= $x ?> <?= $y ?>)"><rect width="19" height="24" fill="#cfe8ed"/><circle cx="9.500" cy="9" r="4.200" fill="#0b7285"/><path d="M2.500 24c0-6 3-9 7-9s7 3 7 9z" fill="#0b7285"/></g><?php endfor ?></svg></span><?php elseif ($id === 'nid'): ?><span class="mini tool"><svg viewBox="0 0 100 126" aria-hidden="true"><?php foreach ([14, 52] as $i => $y): ?><g transform="translate(22 <?= $y ?>)"><rect width="56" height="33" rx="3" fill="#cfe8ed"/><?php if (!$i): ?><rect x="5" y="9" width="14" height="17" fill="#0b7285"/><path d="M24 12h26M24 17h20M24 22h24" stroke="#0b7285" stroke-width="2"/><?php else: ?><path d="M5 8h46M5 13h38" stroke="#0b7285" stroke-width="2"/><path d="M6 20v8M9 20v8M12 20v8M16 20v8M18 20v8M22 20v8M25 20v8M29 20v8M32 20v8M35 20v8M39 20v8M42 20v8M46 20v8M50 20v8" stroke="#0b7285" stroke-width="1.300"/><?php endif ?></g><?php endforeach ?></svg></span><?php else: ?><span class="mini" data-doc="<?= e($id) ?>" aria-hidden="true"></span><?php endif; }
