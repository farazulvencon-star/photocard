<?php
/* নিজস্ব পেমেন্ট ভেরিফাই: ফোন থেকে আসা SMS পড়ে অর্ডারের সঙ্গে মেলায় */

// SMS প্রেরকের নাম → পেমেন্টের মাধ্যম
const SMS_FROM = ['bkash' => 'বিকাশ', 'nagad' => 'নগদ', '16216' => 'রকেট', 'rocket' => 'রকেট', 'dbbl' => 'রকেট'];
const PHONE_LATE = 2700; // এত সেকেন্ড সাড়া না দিলে ফোন বন্ধ ধরা হয়

/* টাকা আসার SMS থেকে তথ্য বের করে। টাকা আসার SMS না হলে null।
   Ref ঘরে প্রেরক যা খুশি লিখতে পারেন, তাই টাকার অঙ্ক সব সময় শুরু থেকে আর TrxID সব সময় শেষ থেকে নেওয়া হয়। */
function parse_sms(string $sender, string $body): ?array {
  $m = SMS_FROM[strtolower(preg_replace('/[^A-Za-z0-9]/', '', $sender))] ?? null; if (!$m) return null;
  $t = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', en($body)));
  if (preg_match('/^(?:you have )?(?:sent|paid|cash ?out|payment (?:of|to)|send money|mobile recharge|reversed)/i', $t) || !preg_match('/received|cash ?in/i', $t)) return null;
  $N = '([\d,]+(?:\.\d{1,2})?)'; $T = '(?:Tk|BDT|৳)\.? ?'; $amt = null;
  if ($m === 'বিকাশ') { if (preg_match("/^(?:You have received|Cash ?In)\b[^\d]{0,40}?$T$N/iu", $t, $x)) $amt = $x[1]; }
  elseif ($m === 'নগদ') { if (preg_match("/^[^\n]*(?:Received|Cash ?In)[^\n]*\n? ?Amount ?: ?$T$N/iu", $t, $x)) $amt = $x[1]; }
  elseif (preg_match("/^[^\d]{0,30}?$T$N (?:received|cash ?in)/iu", $t, $x)) $amt = $x[1];
  if (!preg_match_all('/\b(?:TrxID|TxnID|Trx ID|Txn ID)\s*:?\s*([A-Z0-9]{6,20})\b/i', $t, $y) || $amt === null) return ['method' => $m, 'amount' => null, 'trx' => null, 'from' => ''];
  $from = preg_match($m === 'নগদ' ? '/\n ?Sender ?: ?([\d*xX+]{4,20})/i' : '/\bfrom (?:A\/C ?:? ?)?([\d*xX+]{4,20})/i', $t, $z) ? $z[1] : '';
  return ['method' => $m, 'amount' => str_replace(',', '', $amt), 'trx' => strtoupper(end($y[1])), 'from' => $from];
}
/* ইউজারের দেওয়া নম্বর SMS-এর নম্বরের সঙ্গে মেলে কি না। SMS-এ নম্বর না থাকলে মেলানো যায় না, তখন ঠিক ধরা হয় */
function same_number(string $sms, string $given): bool {
  $tail = preg_match('/(\d+)$/', $sms, $m) ? $m[1] : ''; if (strlen($tail) < 3) return true;
  if (strlen($tail) >= 11 && strlen($given) >= 11 && (strpos($tail, $given) === 0 || strpos($given, $tail) === 0)) return true; // রকেটের বাড়তি সংখ্যা
  $n = min(4, strlen($tail), strlen($given)); return $n >= 3 && substr($tail, -$n) === substr($given, -$n);
}
/* একটি অর্ডার মেলানোর চেষ্টা। ফল: approved, wait (SMS আসেনি), low, number, big, old, off */
function match_order(int $oid): string {
  if (setting('auto_on') !== '1') return 'off';
  return tx(function () use ($oid) {
    $o = row("SELECT * FROM orders WHERE id = ? AND status = 'pending'", [$oid]); if (!$o) return 'off';
    $s = row("SELECT * FROM incoming WHERE trx = ? AND method = ? AND status = 'new' FOR UPDATE", [$o['trx'], $o['method']]); if (!$s) return 'wait';
    if ((int)round($s['amount'] * 100) < (int)$o['price'] * 100) return 'low';
    if (!same_number($s['from_no'], $o['sender'])) return 'number';
    if ((int)$o['price'] > (int)setting('auto_max') || $s['amount'] > (int)setting('auto_max')) return 'big';
    if (abs(strtotime($o['created_at']) - strtotime($s['sms_at'])) > 7 * 86400) return 'old';
    // শর্তসহ দুটি UPDATE: এক SMS-এ এক অর্ডার, এক অর্ডারে এক SMS
    if (!q("UPDATE orders SET status = 'approved', decided_at = ?, decided_by = NULL WHERE id = ? AND status = 'pending'", [now(), $oid])->rowCount()) return 'off';
    q("UPDATE incoming SET status = 'matched', order_id = ? WHERE id = ?", [$oid, $s['id']]);
    grant((int)$o['user_id'], $o['plan_name'], (int)$o['days'], (int)$o['cards']);
    return 'approved';
  });
}
const MATCH_TEXT = ['wait' => 'টাকা আসার খবরের অপেক্ষায়', 'low' => 'প্যাকেজের দামের চেয়ে কম টাকা এসেছে', 'number' => 'যে নম্বর দিয়েছেন সেটি টাকা পাঠানোর নম্বরের সঙ্গে মেলেনি', 'big' => 'অঙ্ক বড়, অ্যাডমিন দেখে চালু করবেন', 'old' => 'লেনদেনটি পুরোনো, অ্যাডমিন দেখে চালু করবেন', 'off' => 'অ্যাডমিন যাচাই করছেন'];
/* হাতে অনুমোদন দিলে SMS-টিও ব্যবহৃত ধরা হয় */
function use_sms(array $o): void { q("UPDATE incoming SET status = 'matched', order_id = ? WHERE trx = ? AND method = ? AND order_id IS NULL LIMIT 1", [$o['id'], $o['trx'], $o['method']]); }
/* ফোন থেকে আসা একটি SMS জমা করে, তারপর অপেক্ষায় থাকা অর্ডার মেলায় */
function take_sms(int $device, string $sender, string $body, int $at): void {
  $p = parse_sms($sender, $body); if (!$p) return; // টাকা আসার SMS নয়, জমা রাখার দরকার নেই
  $st = $p['trx'] === null ? 'unread' : 'new'; $old = $p['trx'] ? row('SELECT id, amount FROM incoming WHERE trx = ? AND method = ? LIMIT 1', [$p['trx'], $p['method']]) : null;
  $h = hash('sha256', strtolower($sender) . '|' . $body);
  if ($old) { if (val('SELECT 1 FROM incoming WHERE hash = ?', [$h])) return; $st = 'suspect'; } // এক TrxID-তে ভিন্ন লেখা
  if (preg_match('/Balance ?:? ?(?:Tk|BDT)\.? ?([\d,]+(?:\.\d+)?)/i', en($body), $b) && $p['amount'] !== null && (float)str_replace(',', '', $b[1]) + 0.01 < (float)$p['amount'] * .95) $st = 'suspect'; // ব্যালেন্স আসা টাকার চেয়ে কম হতে পারে না
  $n = q('INSERT IGNORE INTO incoming (device_id, hash, sender, body, method, amount, trx, from_no, status, sms_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$device, $h, mb_substr($sender, 0, 40), mb_substr($body, 0, 1000), $p['method'], $p['amount'], $p['trx'], mb_substr($p['from'], 0, 30), $st, date('Y-m-d H:i:s', min(time(), $at)), now()])->rowCount();
  if ($n && $st === 'new') foreach (rows("SELECT id FROM orders WHERE trx = ? AND method = ? AND status = 'pending'", [$p['trx'], $p['method']]) as $o) match_order((int)$o['id']);
}
function phone_ok(): bool { return (bool)val('SELECT 1 FROM devices WHERE active = 1 AND last_seen > ? LIMIT 1', [ago(PHONE_LATE)]); }
function site_url(): string {
  $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; $d = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
  if (defined('IN_ADMIN')) $d = rtrim(dirname($d), '/'); return ($s ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $d;
}
