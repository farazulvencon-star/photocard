<?php
/* একটি কাগজ বানানোর পেজ: ?d=কাগজ বা ?s=জমা রাখা কাগজ */
require __DIR__ . '/inc/lib.php'; need_docs(); $u = me(); $saved = null; $sid = (int)($_GET['s'] ?? 0); $id = is_string($_GET['d'] ?? null) ? $_GET['d'] : '';
if ($sid) { $u = need_user(); $r = row('SELECT * FROM docs WHERE id = ? AND user_id = ?', [$sid, $u['id']]); if (!$r) go('docs.php'); $id = $r['doc']; $saved = json_decode($r['data']); }
$d = docs($u && $u['role'] === 'admin')[$id] ?? null; if (!$d || isset(DOC_TOOLS[$id])) go('docs.php'); $st = $d[1] === 'stamp';
$ME = ['doc' => $id, 'user' => (bool)$u, 'signup' => setting('signup') === '1', 'csrf' => csrf(), 'people' => $u ? doc_people((int)$u['id']) : [], 'saved' => $saved, 'sid' => $sid];
head($d[0] . ' | ' . setting('site_name'), ['style', 'paper', 'docs'], $d[0] . ' বানান ও প্রিন্ট করুন।'); ?>
<style id="page-css"></style><body class="docpage"><?php site_header('docs') ?>
<main class="maker"><div class="ask"><a class="back" href="group.php?g=<?= $d[1] ?>"><?= e(SUITES[$d[1]][0] ?? 'সব কাগজ') ?></a><h1><?= e($d[0]) ?></h1><button type="button" class="mini" id="fresh">নতুন গ্রাহক, সব খালি করুন</button>
<form id="fields" onsubmit="return false" autocomplete="off"></form>
<details class="paperset"<?= $st ? ' open' : '' ?>><summary>কাগজ ও লেখার মাপ</summary><div class="fs"><?php if ($st): ?>
<div class="f half"><label for="paper">কোথায় ছাপবেন</label><select id="paper"><option value="legal">স্ট্যাম্প পেপারে (লিগ্যাল মাপ)</option><option value="a4">সাদা এ৪ কাগজে</option></select></div>
<div class="f half onstamp"><label for="sheets">কয়টি স্ট্যাম্প পাতা</label><select id="sheets"><?php foreach ([1, 2, 3, 4, 5, 6] as $n): ?><option value="<?= $n ?>"><?= bn($n) ?>টি</option><?php endforeach ?></select></div>
<div class="f wide onstamp"><label for="gap">ওপরে ফাঁকা থাকবে: <b id="gapv"></b></label><input type="range" id="gap" min="2" max="8" step="0.25"><p class="note">স্ট্যাম্পের ছাপা অংশ স্কেল দিয়ে মেপে এখানে মিলিয়ে নিন। আগে সাদা কাগজে ছেপে স্ট্যাম্পের ওপর ধরে দেখুন। মাপটি মনে থাকবে।</p><p class="note" id="nhint" role="status"></p></div><?php endif ?>
<div class="f half"><label for="font">অক্ষর</label><select id="font"><option value="Noto Serif Bengali">বইয়ের মতো</option><option value="Hind Siliguri">সোজা</option></select></div><div class="f half"><label for="size">লেখার মাপ</label><select id="size"><option value="-1">ছোট</option><option value="0">স্বাভাবিক</option><option value="1">বড়</option><option value="2">আরও বড়</option></select></div></div></details>
<?php if ($st): ?><aside class="law"><b>স্ট্যাম্পের হিসাব</b><p id="law"></p><p>তথ্যটি অর্থ আইন ২০২২-এর তফসিল থেকে নেওয়া। শুল্ক বদলাতে পারে। বড় অঙ্কের লেনদেন বা জমির বিষয়ে স্বাক্ষরের আগে আইনজীবীকে দেখিয়ে নিন।</p></aside><?php endif ?></div>
<div class="view" id="view"><p class="vhint"><span id="left" role="status"></span> কাগজের যেকোনো লেখায় চাপ দিয়ে সরাসরি বদলাতে পারেন। <button type="button" class="link" id="undo" hidden>আগের লেখা ফেরান</button></p><div id="pages" class="<?= '' ?>"></div></div></main>
<div class="lab sheet" id="lab" aria-hidden="true"></div>
<div class="bar docbar"><span id="msg" role="status"></span><button type="button" id="see">কাগজ দেখুন</button><button type="button" id="save">জমা রাখুন</button><button type="button" id="word">Word</button><button type="button" id="print" class="main">প্রিন্ট বা PDF</button></div>
<dialog class="gate" id="gate"><h2></h2><p></p><div class="row"></div></dialog>
<script>window.DOC_ME=<?= json_encode($ME, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><script src="<?= v('js/docs-data.js') ?>"></script><script src="<?= v('js/doc.js') ?>"></script><?php if ($st): ?><script>document.getElementById('law').textContent=DocKit.LAW[DocKit.DOCS.find(d=>d.id===DOC_ME.doc).law][1]</script><?php endif ?></body></html>
