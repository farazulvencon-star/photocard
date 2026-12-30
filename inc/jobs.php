<?php
/* অর্ডার: দাম, আপলোড, টোকেন, অবস্থা, টাকা ও মোছা */
const JOB_STATUS = ['waiting' => 'অপেক্ষায়', 'approved' => 'অনুমোদিত', 'printing' => 'প্রিন্ট হচ্ছে', 'ready' => 'তৈরি', 'done' => 'নিয়ে গেছেন', 'cancelled' => 'বাতিল'];
const JOB_NEXT = ['waiting' => ['approved', 'cancelled'], 'approved' => ['printing', 'ready', 'cancelled'], 'printing' => ['printing', 'ready', 'approved', 'cancelled'], 'ready' => ['printing', 'done', 'approved'], 'done' => ['ready'], 'cancelled' => []];
const PAY_NAMES = ['unpaid' => 'টাকা বাকি', 'cash' => 'নগদ পেয়েছেন', 'bkash' => 'বিকাশে পেয়েছেন', 'nagad' => 'নগদ অ্যাপে পেয়েছেন', 'due' => 'বাকি রাখা'];
const MAX_PAGES = 3000;

/* "১-৩, ৫" → ['1-3,5', ৪]; ভুল হলে null। খালি মানে সব পাতা */
function page_range(string $s, int $pages): ?array {
  $s = preg_replace('/\s+/', '', str_replace(['–', '—', '،', ';'], ['-', '-', ',', ','], en($s))); if ($s === '') return ['', $pages]; $seen = []; $o = [];
  foreach (explode(',', trim($s, ',')) as $p) { if (!preg_match('/^(\d{1,4})(?:-(\d{1,4}))?$/', $p, $m)) return null; $a = (int)$m[1]; $b = isset($m[2]) ? (int)$m[2] : $a; if ($a < 1 || $b < $a || $b > $pages) return null; for ($i = $a; $i <= $b; $i++) $seen[$i] = 1; $o[] = $a === $b ? (string)$a : "$a-$b"; }
  return $o && strlen(implode(',', $o)) <= 120 ? [implode(',', $o), count($seen)] : null;
}
/* একটি ফাইলের নিয়ম যাচাই ও দাম; ভুল হলে লেখা ফেরে */
function price_file(array $P, array $f) {
  $pages = max(1, min(MAX_PAGES, (int)($f['pages'] ?? 1))); $paper = (string)($f['paper'] ?? ''); $color = (string)($f['color'] ?? ''); $copies = (int)($f['copies'] ?? 1);
  if (!isset($P['print'][$paper][$color])) return 'price'; if ($copies < 1 || $copies > 500) return 'copies'; $r = page_range((string)($f['range'] ?? ''), $pages); if (!$r) return 'range';
  $unit = $P['print'][$paper][$color]; return ['pages' => $pages, 'paper' => $paper, 'color' => $color, 'copies' => $copies, 'range' => $r[0], 'n' => $r[1], 'duplex' => empty($f['duplex']) ? 0 : 1, 'unit' => $unit, 'price' => $unit * $r[1] * $copies];
}
function price_extras(array $P, $x): array { $o = []; if (is_array($x)) foreach ($x as $id => $n) { $n = (int)$n; if ($n > 0 && $n <= 999 && isset($P['extra'][(int)$id])) $o[] = ['name' => $P['extra'][(int)$id][0], 'n' => $n, 'unit' => $P['extra'][(int)$id][1], 'price' => $n * $P['extra'][(int)$id][1]]; } return $o; }
function sum_job(array $files, array $ex): int { return (int)min(4000000000, array_sum(array_column($files, 'price')) + array_sum(array_column($ex, 'price'))); }

// ---------- গ্রাহকের দিক ----------
function order_api(string $do): array {
  if (!shop_on()) return ['ok' => false, 'why' => 'off'];
  if ($do === 'order_quote' || $do === 'order_new') {
    $t = shop_by_code(post('shop', 12)); if (!$t) return ['ok' => false, 'why' => 'shop']; if (!$t['open']) return ['ok' => false, 'why' => 'closed'];
    $P = prices_of((int)$t['id']); $j = json_decode(raw_post('data'), true); $F = is_array($j['files'] ?? null) ? array_values($j['files']) : []; $max = max(1, (int)setting('shop_files'));
    if (!$F || count($F) > $max) return ['ok' => false, 'why' => 'files', 'max' => $max]; $O = []; foreach ($F as $i => $f) { $r = is_array($f) ? price_file($P, $f) : 'price'; if (is_string($r)) return ['ok' => false, 'why' => $r, 'at' => $i]; $O[] = $r; }
    $ex = price_extras($P, $j['extras'] ?? null); $sum = sum_job($O, $ex); if ($do === 'order_quote') return ['ok' => true, 'files' => $O, 'extras' => $ex, 'total' => $sum];
    // নতুন অর্ডার: একই দোকানের Wi-Fi থেকে অনেকে দেন, তাই সীমা একটু বেশি
    if (post('site', 20) !== '') return ['ok' => false, 'why' => 'shop']; if (tried('order', ip(), 3600) >= 80 || tried('order', 't' . $t['id'], 3600) >= 400) return ['ok' => false, 'why' => 'many'];
    $o = opts($t); $name = post('name', 60); $ph = clean_login(post('phone', 20)); if ($name === '') return ['ok' => false, 'why' => 'name']; if ((post('phone', 20) !== '' || $o['need_phone']) && (!$ph || strpos($ph, '@'))) return ['ok' => false, 'why' => 'phone'];
    $mb = max(1, (int)setting('shop_file_mb')); foreach ($F as $i => $f) { $s = (int)($f['size'] ?? 0); if ($s < 1 || $s > $mb * 1048576) return ['ok' => false, 'why' => 'size', 'at' => $i, 'max' => $mb]; if (!isset(FILE_KINDS[(string)($f['ext'] ?? '')])) return ['ok' => false, 'why' => 'type', 'at' => $i]; }
    $used = (int)val('SELECT COALESCE(SUM(size), 0) FROM job_files WHERE tenant_id = ? AND deleted_at IS NULL', [$t['id']]); if ($used + array_sum(array_map(fn($f) => (int)$f['size'], $F)) > max(1, (int)setting('shop_space_mb')) * 1048576) return ['ok' => false, 'why' => 'space'];
    attempt('order', ip()); attempt('order', 't' . $t['id']); $link = bin2hex(random_bytes(16));
    $ids = tx(function () use ($t, $link, $sum, $name, $ph, $ex, $F, $O) { q('INSERT INTO jobs (tenant_id, link, total, customer, phone, note, extras, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$t['id'], $link, $sum, $name, (string)$ph, post('note', 300), json_encode($ex, JSON_UNESCAPED_UNICODE), now(), now()]); $jid = (int)db()->lastInsertId(); $ids = [];
      foreach ($F as $i => $f) { $r = $O[$i]; $n = preg_replace('/[\x00-\x1f\x7f<>:"\/\\\\|?*]+/u', ' ', mb_substr((string)($f['name'] ?? 'file'), 0, 110)) ?? 'file'; q('INSERT INTO job_files (tenant_id, job_id, name, ext, size, parts, disk, pages, paper, color, copies, page_range, duplex, price, delete_after, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$t['id'], $jid, trim($n) ?: 'file', $f['ext'], (int)$f['size'], (int)ceil((int)$f['size'] / PART), bin2hex(random_bytes(16)), $r['pages'], $r['paper'], $r['color'], $r['copies'], $r['range'], $r['duplex'], $r['price'], date('Y-m-d H:i:s', time() + 7200), now()]); $ids[] = (int)db()->lastInsertId(); } return $ids; });
    return ['ok' => true, 'link' => $link, 'files' => $ids, 'part' => PART, 'total' => $sum];
  }
  $j = row('SELECT * FROM jobs WHERE link = ?', [post('link', 32)]); if (!$j) return ['ok' => false, 'why' => 'gone']; $tid = (int)$j['tenant_id'];
  if ($do === 'order_part') {
    if ($j['status'] !== 'draft') return ['ok' => false, 'why' => 'gone']; $f = row('SELECT * FROM job_files WHERE id = ? AND job_id = ? AND deleted_at IS NULL', [(int)post('file'), $j['id']]); $n = (int)post('n'); $up = $_FILES['part'] ?? null;
    if (!$f || $n < 0 || $n >= (int)$f['parts'] || !is_array($up) || ($up['error'] ?? 1) !== 0 || !is_uploaded_file($up['tmp_name'])) return ['ok' => false, 'why' => 'part']; $want = $n === (int)$f['parts'] - 1 ? (int)$f['size'] - PART * $n : PART;
    if ((int)$up['size'] !== $want) return ['ok' => false, 'why' => 'part']; $b = (string)file_get_contents($up['tmp_name']); if ($n === 0 && sniff($b) !== $f['ext']) { return ['ok' => false, 'why' => 'type']; } return ['ok' => put_part($f['disk'], $n, $b), 'why' => 'disk'];
  }
  if ($do === 'order_done') {
    if ($j['status'] !== 'draft') return ['ok' => $j['token'] !== null, 'token' => (int)$j['token'], 'why' => 'gone']; $t = row('SELECT * FROM tenants WHERE id = ?', [$tid]); if (!$t['open']) return ['ok' => false, 'why' => 'closed']; $P = prices_of($tid); $F = rows('SELECT * FROM job_files WHERE job_id = ? ORDER BY id', [$j['id']]); $R = [];
    foreach ($F as $i => $f) { if (!$f['ok']) { $b = get_all($f); if ($b === null || strlen($b) !== (int)$f['size']) return ['ok' => false, 'why' => 'part', 'at' => $i]; [$ok, $n] = inspect($b, $f['ext']); unset($b); if (!$ok) { drop_file($f, 'bad'); audit($tid, 'refused', (int)$j['id'], (int)$f['id'], null, $f['name']); return ['ok' => false, 'why' => 'type', 'at' => $i]; }
        if ($n > 0 && $n !== (int)$f['pages']) $f['pages'] = $n; if ($n > MAX_PAGES) return ['ok' => false, 'why' => 'range', 'at' => $i]; q('UPDATE job_files SET ok = 1, counted = ?, pages = ? WHERE id = ?', [$n > 0 ? 1 : 0, $f['pages'], $f['id']]); }
      $r = price_file($P, ['range' => $f['page_range']] + $f); if (is_string($r)) return ['ok' => false, 'why' => $r, 'at' => $i]; $R[$f['id']] = $r; }
    $sum = sum_job($R, json_decode((string)$j['extras'], true) ?: []); if ($sum !== (int)post('total')) { q('UPDATE jobs SET total = ? WHERE id = ?', [$sum, $j['id']]); return ['ok' => false, 'why' => 'changed', 'total' => $sum, 'pages' => array_values(array_map(fn($r) => $r['pages'], $R))]; }
    $tok = tx(function () use ($tid, $j, $R, $sum, $t) { $T = row('SELECT token_day, token_no FROM tenants WHERE id = ? FOR UPDATE', [$tid]); if (val('SELECT status FROM jobs WHERE id = ? FOR UPDATE', [$j['id']]) !== 'draft') return (int)val('SELECT token FROM jobs WHERE id = ?', [$j['id']]); $d = date('Y-m-d'); $no = $T['token_day'] === $d ? (int)$T['token_no'] + 1 : 1;
      q('UPDATE tenants SET token_day = ?, token_no = ?, rev = rev + 1 WHERE id = ?', [$d, $no, $tid]); $del = date('Y-m-d H:i:s', time() + 3600 * (int)opts($t)['keep_wait']); foreach ($R as $id => $r) q('UPDATE job_files SET price = ?, delete_after = ? WHERE id = ?', [$r['price'], $del, $id]);
      q("UPDATE jobs SET status = 'waiting', token = ?, token_day = ?, total = ?, created_at = ?, updated_at = ? WHERE id = ?", [$no, $d, $sum, now(), now(), $j['id']]); return $no; });
    audit($tid, 'order', (int)$j['id']); return ['ok' => true, 'token' => $tok];
  }
  if ($j['status'] === 'draft') return ['ok' => false, 'why' => 'gone'];
  if ($do === 'order_cancel') { if (!q("UPDATE jobs SET status = 'cancelled', reason = 'গ্রাহক বাতিল করেছেন', updated_at = ? WHERE id = ? AND status = 'waiting' AND paid = 0", [now(), $j['id']])->rowCount()) return ['ok' => false, 'why' => 'late']; expire_files((int)$j['id'], 0); audit($tid, 'cancelled', (int)$j['id'], null, null, 'গ্রাহক'); bump($tid); sweep(20, (int)$j['id']); return ['ok' => true]; }
  if ($do === 'order_trx') { $x = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', en(post('trx', 40)))); if (strlen($x) < 4 || (int)$j['paid'] >= (int)$j['total']) return ['ok' => false, 'why' => 'trx']; q('UPDATE jobs SET pay_note = ?, updated_at = ? WHERE id = ?', [$x, now(), $j['id']]); audit($tid, 'trx', (int)$j['id'], null, null, $x); bump($tid); return ['ok' => true]; }
  return ['ok' => true] + public_job($j);
}
/* গ্রাহক যা দেখেন: নিজের অর্ডারের অবস্থা, অন্যের কিছু নয় */
function public_job(array $j): array {
  $w = ['waiting', 'approved', 'printing']; $ahead = in_array($j['status'], $w, true) ? (int)val("SELECT COUNT(*) FROM jobs WHERE tenant_id = ? AND status IN ('waiting', 'approved', 'printing') AND id < ?", [$j['tenant_id'], $j['id']]) : 0;
  $F = rows('SELECT name, pages, paper, color, copies, page_range, price, delete_after, deleted_at FROM job_files WHERE job_id = ? ORDER BY id', [$j['id']]);
  return ['token' => (int)$j['token'], 'status' => $j['status'], 'reason' => $j['reason'], 'pay' => $j['pay'], 'total' => (int)$j['total'], 'paid' => (int)$j['paid'], 'trx' => $j['pay_note'], 'ahead' => $ahead, 'files' => array_map(fn($f) => ['name' => $f['name'], 'copies' => (int)$f['copies'], 'deleted' => $f['deleted_at'] ? strtotime($f['deleted_at']) : 0, 'until' => strtotime($f['delete_after'])], $F)];
}

// ---------- দোকানদারের দিক ----------
function shop_api(string $do, array $u): array {
  if (!shop_allowed($u)) return ['ok' => false, 'why' => shop_on() ? 'premium' : 'off']; $t = my_shop($u); if (!$t) return ['ok' => false, 'why' => 'shop']; $tid = (int)$t['id']; session_write_close(); // পোলিং যেন অন্য অনুরোধ আটকে না রাখে
  if ($do === 'shop_queue') { soft_sweep(); if (post('rev') !== '' && (int)post('rev') === (int)$t['rev'] && post('day', 10) === '') return ['ok' => true, 'same' => 1]; return ['ok' => true, 'rev' => (int)$t['rev']] + queue_of($tid, post('day', 10)); }
  $j = row("SELECT * FROM jobs WHERE id = ? AND tenant_id = ? AND status <> 'draft'", [(int)post('job'), $tid]); if (!$j) return ['ok' => false, 'why' => 'gone']; $jid = (int)$j['id']; $o = opts($t); $locked = $o['pay_first'] && (int)$j['paid'] < (int)$j['total'];
  if ($do === 'job_get') return ['ok' => true, 'job' => full_job($j)];
  if ($do === 'job_set') {
    $s = post('to', 10); if (!in_array($s, JOB_NEXT[$j['status']] ?? [], true)) return ['ok' => false, 'why' => 'state']; if ($s === 'printing' && $locked) return ['ok' => false, 'why' => 'pay'];
    if ($s === 'printing' && !val('SELECT 1 FROM job_files WHERE job_id = ? AND deleted_at IS NULL', [$jid])) return ['ok' => false, 'why' => 'nofile'];
    $re = $s === 'printing' && (int)$j['prints'] > 0; if (!q('UPDATE jobs SET status = ?, reason = ?, prints = prints + ?, ready_at = ?, updated_at = ? WHERE id = ? AND status = ?', [$s, $s === 'cancelled' ? (post('reason', 160) ?: 'দোকান বাতিল করেছে') : '', $s === 'printing' ? 1 : 0, $s === 'ready' ? now() : $j['ready_at'], now(), $jid, $j['status']])->rowCount() && $s !== 'printing') return ['ok' => false, 'why' => 'state'];
    if ($s === 'ready') expire_files($jid, 3600 * (int)$o['keep_done']); if ($s === 'cancelled') { expire_files($jid, 0); sweep(20, $jid); } audit($tid, $re ? 'reprint' : $s, $jid, null, (int)$u['id'], $s === 'cancelled' ? post('reason', 160) : ''); bump($tid); return ['ok' => true, 'job' => full_job(row('SELECT * FROM jobs WHERE id = ?', [$jid]))];
  }
  if ($do === 'job_pay') {
    $m = post('method', 10); $left = (int)$j['total'] - (int)$j['paid'];
    if ($m === 'due') { if ($left <= 0) return ['ok' => false, 'why' => 'state']; q("UPDATE jobs SET pay = 'due', updated_at = ? WHERE id = ?", [now(), $jid]); audit($tid, 'due', $jid, null, (int)$u['id']); }
    else { $back = post('back') === '1'; $a = $back ? -(int)$j['paid'] : (post('amount', 12) === '' ? $left : (paisa(post('amount', 12)) ?? 0)); if (!in_array($m, ['cash', 'bkash', 'nagad'], true) || $a === 0 || (!$back && ($a < 0 || $a > $left))) return ['ok' => false, 'why' => 'amount'];
      tx(function () use ($tid, $jid, $a, $m, $u, $j) { $c = row('SELECT paid, total FROM jobs WHERE id = ? FOR UPDATE', [$jid]); if ((int)$c['paid'] !== (int)$j['paid']) throw new RuntimeException('pay race'); 
        // ফেরালে প্রতিটি মাধ্যমের হিসাব আলাদা করে উল্টো বসে, যাতে দিনের আয় ঠিক থাকে
        $L = $a > 0 ? [[$m, $a]] : array_map(fn($r) => [$r['method'], -(int)$r['a']], rows('SELECT method, SUM(amount) a FROM job_payments WHERE job_id = ? GROUP BY method HAVING a <> 0', [$jid]));
        foreach ($L as [$k, $x]) q('INSERT INTO job_payments (tenant_id, job_id, amount, method, note, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$tid, $jid, $x, $k, post('note', 80), $u['id'], now()]);
        $p = (int)$c['paid'] + $a; q('UPDATE jobs SET paid = ?, pay = ?, updated_at = ? WHERE id = ?', [$p, $p >= (int)$c['total'] ? $m : ($p > 0 ? 'due' : 'unpaid'), now(), $jid]); }); audit($tid, $back ? 'refund' : 'paid', $jid, null, (int)$u['id'], $m . ' ' . money($a)); }
    bump($tid); return ['ok' => true, 'job' => full_job(row('SELECT * FROM jobs WHERE id = ?', [$jid]))];
  }
  if ($do === 'job_fix') { // ফাইলের নিয়ম বদলালে দাম সার্ভার আবার হিসাব করে
    if (in_array($j['status'], ['done', 'cancelled'], true)) return ['ok' => false, 'why' => 'state']; $f = row('SELECT * FROM job_files WHERE id = ? AND job_id = ?', [(int)post('file'), $jid]); $d = json_decode(raw_post('data'), true); if (!$f || !is_array($d)) return ['ok' => false, 'why' => 'gone']; if ($f['counted']) $d['pages'] = $f['pages'];
    $r = price_file(prices_of($tid), $d); if (is_string($r)) return ['ok' => false, 'why' => $r]; tx(function () use ($r, $f, $jid, $j) { q('UPDATE job_files SET pages = ?, paper = ?, color = ?, copies = ?, page_range = ?, duplex = ?, price = ? WHERE id = ?', [$r['pages'], $r['paper'], $r['color'], $r['copies'], $r['range'], $r['duplex'], $r['price'], $f['id']]);
      $sum = sum_job(rows('SELECT price FROM job_files WHERE job_id = ?', [$jid]), json_decode((string)$j['extras'], true) ?: []); $p = (int)$j['paid']; q('UPDATE jobs SET total = ?, pay = ?, updated_at = ? WHERE id = ?', [$sum, $p <= 0 ? ($j['pay'] === 'due' ? 'due' : 'unpaid') : ($p < $sum ? 'due' : ($j['pay'] === 'due' ? 'cash' : $j['pay'])), now(), $jid]); });
    audit($tid, 'edit', $jid, (int)$f['id'], (int)$u['id'], money((int)$j['total']) . ' → ' . money((int)val('SELECT total FROM jobs WHERE id = ?', [$jid]))); bump($tid); return ['ok' => true, 'job' => full_job(row('SELECT * FROM jobs WHERE id = ?', [$jid]))];
  }
  if ($do === 'job_wipe') { expire_files($jid, 0); sweep(30, $jid, (int)$u['id']); bump($tid); return ['ok' => true, 'job' => full_job(row('SELECT * FROM jobs WHERE id = ?', [$jid]))]; }
  return ['ok' => false, 'why' => 'method'];
}
function brief(array $j): array { return ['id' => (int)$j['id'], 'token' => (int)$j['token'], 'day' => $j['token_day'], 'status' => $j['status'], 'pay' => $j['pay'], 'total' => (int)$j['total'], 'paid' => (int)$j['paid'], 'customer' => $j['customer'], 'at' => strtotime($j['created_at']), 'trx' => $j['pay_note'] !== '', 'files' => (int)($j['nf'] ?? 0), 'live' => (int)($j['nl'] ?? 0)]; }
function queue_of(int $tid, string $day): array {
  $c = '(SELECT COUNT(*) FROM job_files f WHERE f.job_id = j.id) nf, (SELECT COUNT(*) FROM job_files f WHERE f.job_id = j.id AND f.deleted_at IS NULL) nl'; $d = preg_match('/^\d{4}-\d\d-\d\d$/', $day) ? $day : date('Y-m-d');
  $open = rows("SELECT j.*, $c FROM jobs j WHERE j.tenant_id = ? AND j.status IN ('waiting', 'approved', 'printing', 'ready') ORDER BY j.id LIMIT 300", [$tid]); $end = rows("SELECT j.*, $c FROM jobs j WHERE j.tenant_id = ? AND j.status IN ('done', 'cancelled') AND j.token_day = ? ORDER BY j.id DESC LIMIT 300", [$tid, $d]);
  $in = ['cash' => 0, 'bkash' => 0, 'nagad' => 0]; foreach (rows('SELECT method, SUM(amount) a FROM job_payments WHERE tenant_id = ? AND created_at >= ? AND created_at < ? GROUP BY method', [$tid, "$d 00:00:00", date('Y-m-d 00:00:00', strtotime($d) + 86400)]) as $r) $in[$r['method']] = (int)$r['a'];
  $due = row("SELECT COUNT(*) n, COALESCE(SUM(CAST(total AS SIGNED) - paid), 0) a FROM jobs WHERE tenant_id = ? AND status IN ('ready', 'done') AND paid < total", [$tid]);
  return ['jobs' => array_map('brief', array_merge($open, $end)), 'day' => $d, 'income' => $in, 'orders' => (int)val("SELECT COUNT(*) FROM jobs WHERE tenant_id = ? AND token_day = ? AND status <> 'draft'", [$tid, $d]), 'due' => (int)$due['a'], 'dueN' => (int)$due['n'], 'month' => (int)val('SELECT COALESCE(SUM(amount), 0) FROM job_payments WHERE tenant_id = ? AND created_at >= ?', [$tid, date('Y-m-01 00:00:00')])];
}
function full_job(array $j): array {
  $F = rows('SELECT * FROM job_files WHERE job_id = ? ORDER BY id', [$j['id']]); $j['nf'] = count($F); $j['nl'] = count(array_filter($F, fn($f) => !$f['deleted_at']));
  return brief($j) + ['link' => $j['link'], 'phone' => $j['phone'], 'note' => $j['note'], 'payNote' => $j['pay_note'], 'reason' => $j['reason'], 'prints' => (int)$j['prints'], 'extras' => json_decode((string)$j['extras'], true) ?: [], 'items' => array_map(fn($f) => ['id' => (int)$f['id'], 'name' => $f['name'], 'ext' => $f['ext'], 'size' => (int)$f['size'], 'pages' => (int)$f['pages'], 'counted' => (int)$f['counted'], 'paper' => $f['paper'], 'color' => $f['color'], 'copies' => (int)$f['copies'], 'range' => $f['page_range'], 'duplex' => (int)$f['duplex'], 'price' => (int)$f['price'], 'until' => strtotime($f['delete_after']), 'deleted' => $f['deleted_at'] ? strtotime($f['deleted_at']) : 0], $F),
    'log' => array_map(fn($a) => ['act' => $a['action'], 'info' => $a['info'], 'who' => $a['who'], 'at' => strtotime($a['created_at']), 'file' => (int)$a['file_id']], rows('SELECT a.*, u.name who FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id WHERE a.job_id = ? ORDER BY a.id DESC LIMIT 60', [$j['id']]))];
}

// ---------- মোছা: cron.php এবং দোকান খোলা থাকলে নিজে থেকেও ----------
function expire_files(int $job, int $sec): void { q('UPDATE job_files SET delete_after = LEAST(delete_after, ?) WHERE job_id = ? AND deleted_at IS NULL', [date('Y-m-d H:i:s', time() + $sec), $job]); }
function drop_file(array $f, string $why, ?int $uid = null): bool { if (!drop_disk($f['disk'])) { error_log('file not deleted: ' . $f['id']); return false; } q('UPDATE job_files SET deleted_at = ? WHERE id = ? AND deleted_at IS NULL', [now(), $f['id']]); audit((int)$f['tenant_id'], 'deleted', (int)$f['job_id'], (int)$f['id'], $uid, $why); return true; }
function sweep(int $max = 500, int $job = 0, ?int $uid = null): int {
  $n = 0; $T = []; foreach (rows('SELECT * FROM job_files WHERE deleted_at IS NULL AND delete_after <= ?' . ($job ? ' AND job_id = ' . $job : '') . ' ORDER BY delete_after LIMIT ' . $max, [now()]) as $f) if (drop_file($f, $uid ? 'manual' : 'auto', $uid)) { $n++; $T[$f['tenant_id']] = 1; } foreach (array_keys($T) as $t) bump((int)$t); return $n;
}
function soft_sweep(): void { $f = store_dir() . '/swept'; if (@filemtime($f) > time() - 300) return; @touch($f); sweep(40); }
/* cron: মেয়াদ শেষের ফাইল, অসম্পূর্ণ অর্ডার, মালিকহীন ফাইল ও পুরোনো ব্যক্তিগত তথ্য */
function clean_all(): array {
  $n = sweep(2000); $d = q("DELETE FROM jobs WHERE status = 'draft' AND created_at < ? AND NOT EXISTS (SELECT 1 FROM job_files f WHERE f.job_id = jobs.id AND f.deleted_at IS NULL)", [ago(10800)])->rowCount(); $o = 0;
  foreach (glob(store_dir() . '/*', GLOB_ONLYDIR) ?: [] as $p) { $b = basename($p); if (preg_match('/^[0-9a-f]{32}$/', $b) && @filemtime($p) < time() - 10800 && !val('SELECT 1 FROM job_files WHERE disk = ? AND deleted_at IS NULL', [$b]) && drop_disk($b)) $o++; }
  $p = q("UPDATE jobs SET customer = '', phone = '', note = '', pay_note = '' WHERE created_at < ? AND status IN ('done', 'cancelled') AND (paid >= total OR status = 'cancelled') AND (customer <> '' OR phone <> '')", [ago(90 * 86400)])->rowCount(); q('DELETE FROM audit_logs WHERE created_at < ?', [ago(365 * 86400)]);
  @file_put_contents(store_dir() . '/cron', now()); return ['files' => $n, 'drafts' => $d, 'orphans' => $o, 'names' => $p];
}
