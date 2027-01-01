<?php
/* একটি টুলের পেজ: ?t=টুল। পুরো কাজ ব্রাউজারে */
require __DIR__ . '/inc/lib.php'; $u = me(); $id = is_string($_GET['t'] ?? null) ? $_GET['t'] : ''; $T = tools($u && $u['role'] === 'admin'); $t = $T[$id] ?? null; if (!$t) go('tools.php');
$ME = ['id' => $id, 'user' => (bool)$u, 'signup' => setting('signup') === '1', 'csrf' => csrf()]; $same = array_slice(array_filter($T, fn($x, $k) => $x[1] === $t[1] && $k !== $id, ARRAY_FILTER_USE_BOTH), 0, 6, true);
head($t[0] . ' | ' . setting('site_name'), ['style', 'docs', 'tools'], $t[0] . ': ' . $t[2] . '।'); ?>
<style id="page-css"></style><body class="docpage toolpage"><?php site_header('tools') ?>
<main class="maker"><div class="ask"><a class="back" href="group.php?g=t-<?= $t[1] ?>"><?= SUITES['t-' . ($t[1] === 'edu' ? 'make' : $t[1])][0] ?></a><h1><?= $t[0] ?></h1><div id="opts"></div>
<nav class="same" aria-label="একই ধরনের টুল"><b>একই ধরনের টুল</b><?php foreach ($same as $k => $x): ?><a href="tool.php?t=<?= $k ?>"><?= $x[0] ?></a><?php endforeach ?></nav></div>
<div class="view" id="view"><div id="out"></div></div></main>
<div class="bar docbar"><span id="msg" role="status"></span><button type="button" id="see">ফল দেখুন</button><button type="button" id="share" hidden>শেয়ার</button><button type="button" id="print" hidden>প্রিন্ট</button><button type="button" id="go" hidden>শুরু করুন</button><button type="button" id="save" class="main" hidden>ডাউনলোড</button></div>
<dialog class="gate" id="gate"><h2></h2><p></p><div class="row"></div></dialog><div id="paper" aria-hidden="true"></div>
<script>window.TOOL=<?= json_encode($ME, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><script src="<?= v('js/docs-data.js') ?>"></script><script src="<?= v('js/tools/kit.js') ?>"></script><script src="<?= v('js/tools/' . tool_file($id) . '.js') ?>"></script><script>Kit.start()</script></body></html>
