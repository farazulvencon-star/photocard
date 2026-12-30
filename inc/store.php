<?php
/* গ্রাহকের ফাইল রাখা: public_html-এর বাইরে, টুকরো টুকরো, প্রতিটি টুকরো AES-256-GCM দিয়ে এনক্রিপ্ট করা।
   ফাইল কখনো সরাসরি লিংকে খোলে না; file.php অনুমতি দেখে খুলে দেয়। */
const PART = 1048576; // ১ MB
function store_dir(): string {
  global $cfgFile; static $d; if ($d) return $d; $d = dirname($cfgFile) . '/photocard-files';
  if (!is_dir($d)) { @mkdir($d, 0700, true); @file_put_contents($d . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n"); @file_put_contents($d . '/index.html', ''); }
  return $d;
}
/* চাবির অর্ধেক ডিস্কে, অর্ধেক ডেটাবেজে। তাই শুধু একটি হাতে পেলে ফাইল পড়া যায় না */
function store_key(): string {
  static $k; if ($k) return $k; $f = store_dir() . '/key.php'; $x = @is_file($f) ? require $f : null;
  if (!is_string($x) || strlen($x) !== 64) { $x = bin2hex(random_bytes(32)); $h = @fopen($f, 'x'); if ($h) { fwrite($h, "<?php return '$x';\n"); fclose($h); @chmod($f, 0600); } else { clearstatcache(); $x = @is_file($f) ? require $f : null; } }
  if (!is_string($x) || strlen($x) !== 64) throw new RuntimeException('store key'); if (setting('shop_secret') === '') return ''; return $k = hash_hmac('sha256', setting('shop_secret'), hex2bin($x), true);
}
function store_ready(): bool { try { return strlen(store_key()) === 32 && is_writable(store_dir()); } catch (Throwable $e) { return false; } }
function part_path(string $disk, int $n): string { return store_dir() . "/$disk/$n"; }
function put_part(string $disk, int $n, string $data): bool {
  $d = store_dir() . "/$disk"; if (!is_dir($d) && !@mkdir($d, 0700) && !is_dir($d)) return false; $iv = random_bytes(12); $tag = '';
  $c = openssl_encrypt($data, 'aes-256-gcm', store_key(), OPENSSL_RAW_DATA, $iv, $tag, "$disk/$n"); $t = part_path($disk, $n) . '.' . bin2hex(random_bytes(4));
  return $c !== false && @file_put_contents($t, $iv . $tag . $c) === strlen($c) + 28 && @rename($t, part_path($disk, $n));
}
function get_part(string $disk, int $n): ?string { $x = @file_get_contents(part_path($disk, $n)); if ($x === false || strlen($x) < 28) return null; $p = openssl_decrypt(substr($x, 28), 'aes-256-gcm', store_key(), OPENSSL_RAW_DATA, substr($x, 0, 12), substr($x, 12, 16), "$disk/$n"); return $p === false ? null : $p; }
function get_all(array $f): ?string { $o = ''; for ($i = 0; $i < (int)$f['parts']; $i++) { $p = get_part($f['disk'], $i); if ($p === null) return null; $o .= $p; } return $o; }
function drop_disk(string $disk): bool { if (!preg_match('/^[0-9a-f]{32}$/', $disk)) return false; $d = store_dir() . "/$disk"; if (!is_dir($d)) return true; foreach (glob("$d/*") ?: [] as $f) @unlink($f); @rmdir($d); clearstatcache(); return !is_dir($d); }

// ---------- ফাইলের আসল ধরন যাচাই ----------
const FILE_KINDS = ['pdf' => 'PDF', 'jpg' => 'ছবি', 'png' => 'ছবি', 'webp' => 'ছবি', 'docx' => 'Word'];
/* নামের শেষ অংশ নয়, ভেতরের তথ্য দেখে ধরা হয়; '' মানে নেওয়া যাবে না */
function sniff(string $b): string {
  if (strncmp($b, "\xFF\xD8\xFF", 3) === 0) return 'jpg'; if (strncmp($b, "\x89PNG\r\n\x1a\n", 8) === 0) return 'png'; if (strncmp($b, 'RIFF', 4) === 0 && substr($b, 8, 4) === 'WEBP') return 'webp';
  if (strpos(substr($b, 0, 1024), '%PDF-') !== false) return 'pdf'; if (strncmp($b, "PK\x03\x04", 4) === 0) return 'docx'; return '';
}
/* পুরো ফাইল যাচাই। [ঠিক আছে?, পাতা (০ = গোনা যায়নি)] */
function inspect(string $b, string $ext): array {
  if (sniff($b) !== $ext) return [false, 0];
  if ($ext === 'pdf') { if (strpos(substr($b, -2048), '%%EOF') === false && strpos($b, 'startxref') === false) return [false, 0]; return [true, pdf_pages($b)]; }
  if ($ext === 'docx') return [strpos($b, 'word/document.xml') !== false && stripos($b, 'vbaProject.bin') === false && strpos($b, "PK\x05\x06") !== false, 0]; // ম্যাক্রোসহ Word ফাইল নয়
  $s = @getimagesizefromstring($b); return [$s && $s[0] > 0 && $s[1] > 0 && $s[0] * $s[1] <= 150000000 && [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$s[2]] === $ext, 1];
}
/* PDF-এর পাতা গোনা: পাতার গাছের মূল থেকে, না পেলে আলাদা পাতা গুনে। গ্রাহকের ব্রাউজারের কথা এতে যাচাই হয় */
function pdf_pages(string $b): int {
  $t = $b; $off = 0; $left = 60000000; // চাপা অংশ খুলে, স্মৃতির সীমা রেখে
  if (preg_match_all('/\/Type\s*\/ObjStm\b/', $b, $m, PREG_OFFSET_CAPTURE)) foreach ($m[0] as [, $at]) { $s = strpos($b, 'stream', $at); if ($s === false) continue; $s += 6; if (($b[$s] ?? '') === "\r") $s++; if (($b[$s] ?? '') === "\n") $s++; $e = strpos($b, 'endstream', $s); if ($e === false) continue; $x = @gzuncompress(substr($b, $s, $e - $s), 20000000); if ($x === false) $x = @gzinflate(substr($b, $s + 2, $e - $s - 2), 20000000); if ($x !== false) { $left -= strlen($x); if ($left < 0) break; $t .= "\n" . $x; } }
  if (strpos($b, '/Encrypt') !== false) return 0;
  $n = preg_match_all('/\/Type\s*\/Page(?![a-zA-Z])/', $t); $max = 0; if (preg_match_all('/\/Count\s+(\d+)/', $t, $c)) $max = max(array_map('intval', $c[1]));
  return $n > 0 && $max > 0 ? ($n === $max ? $n : 0) : 0; // দুই হিসাব না মিললে দোকানদার মিলিয়ে নেবেন
}
/* cron.php লিংকে চালালে যে চাবি লাগে */
function cron_key(): string { return substr(hash_hmac("sha256", "cron", store_key()), 0, 32); }
