<?php if (!defined('IN_ADMIN')) exit;
$d0 = date('Y-m-d 00:00:00'); $m0 = date('Y-m-01 00:00:00');
$by = array_column(rows('SELECT DATE(created_at) d, COUNT(*) n FROM cards WHERE created_at >= ? GROUP BY DATE(created_at)', [date('Y-m-d 00:00:00', strtotime('-13 days'))]), 'n', 'd');
$days = []; for ($i = 13; $i >= 0; $i--) { $x = date('Y-m-d', strtotime("-$i days")); $days[$x] = (int)($by[$x] ?? 0); } $mx = max(1, max($days)); ?>
<h1>সারাংশ</h1>
<?php if ($pending): ?><a class="todo" href="?p=orders"><b><?= bn($pending) ?>টি পেমেন্ট</b> যাচাইয়ের অপেক্ষায়</a><?php endif ?>
<dl class="stats">
<div><dt>আজকের কার্ড</dt><dd><?= num($days[date('Y-m-d')]) ?></dd></div>
<div><dt>এ মাসের আয়</dt><dd><?= taka(val("SELECT COALESCE(SUM(price),0) FROM orders WHERE status='approved' AND decided_at >= ?", [$m0])) ?></dd></div>
<div><dt>মোট ইউজার</dt><dd><?= num(val('SELECT COUNT(*) FROM users')) ?></dd></div>
<div><dt>আজ নতুন</dt><dd><?= num(val('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$d0])) ?></dd></div>
<div><dt>চালু প্রিমিয়াম</dt><dd><?= num(val('SELECT COUNT(*) FROM users WHERE premium_until > ?', [now()])) ?></dd></div></dl>
<section><h2>গত ১৪ দিনে কত কার্ড নামানো হয়েছে</h2><ol class="chart"><?php foreach ($days as $d => $n): ?><li><b><?= $n ? num($n) : '' ?></b><i style="height:<?= round($n / $mx * 120) ?>px"></i><span><?= bn(date('j', strtotime($d))) ?></span></li><?php endforeach ?></ol></section>
<div class="cols"><section><h2>সবশেষ কার্ড</h2><ul class="list"><?php $tn = templates(); foreach ($L = rows('SELECT c.*, u.name FROM cards c JOIN users u ON u.id = c.user_id ORDER BY c.id DESC LIMIT 12') as $c): ?><li><div><b><?= e($c['title']) ?></b><small><a href="?p=user&amp;id=<?= $c['user_id'] ?>"><?= e($c['name']) ?></a>, <?= e($tn[$c['tpl']] ?? $c['tpl']) ?>, <?= day($c['created_at'], true) ?></small></div></li><?php endforeach ?></ul><?php if (!$L): ?><p class="note">এখনো কোনো কার্ড নামানো হয়নি।</p><?php endif ?></section>
<section><h2>অ্যাডমিনদের কাজ</h2><ul class="list"><?php foreach ($L = rows('SELECT l.*, u.name FROM logs l JOIN users u ON u.id = l.admin_id ORDER BY l.id DESC LIMIT 12') as $l): ?><li><div><?= e($l['action']) ?><small><?= e($l['name']) ?>, <?= day($l['created_at'], true) ?></small></div></li><?php endforeach ?></ul><?php if (!$L): ?><p class="note">এখনো কিছু বদলানো হয়নি।</p><?php endif ?></section></div>
