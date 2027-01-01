<?php
/* গ্রাহকের টোকেন ও অর্ডারের অবস্থা: ?j=গোপন লিংক */
require __DIR__ . '/inc/lib.php'; $l = is_string($_GET['j'] ?? null) ? $_GET['j'] : ''; $j = shop_on() ? job_by_link($l) : null;
if ($j === false) { http_response_code(429); header('Retry-After: 600'); open_page('কিছুক্ষণ পর চেষ্টা করুন', 'এই ইন্টারনেট সংযোগ থেকে অনেকবার ভুল লিংক খোলা হয়েছে। ১০ মিনিট পর নিজে থেকেই খুলবে।', ''); close_page(); exit; }
if ($j && $j['status'] === 'draft') $j = null;
if (!$j) { http_response_code(404); open_page('অর্ডারটি পাওয়া যায়নি', 'লিংকটি ঠিক আছে কি না দেখুন, বা দোকানে টোকেন নম্বর বলুন।', ''); close_page(); exit; }
$t = row('SELECT * FROM tenants WHERE id = ?', [$j['tenant_id']]); $o = opts($t); $logo = shop_logo($t); head('টোকেন ' . bn($j['token']) . ' | ' . $t['name'], ['shop']); ?>
<body class="cust"><header class="shead"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt=""><?php endif ?><div><h1><?= e($t['name']) ?></h1><p><?= e($t['address']) ?></p></div><button type="button" id="lang" lang="en">English</button></header>
<main id="track"></main><footer class="sfoot"><?php if ($t['phone']): ?><a href="tel:<?= e($t['phone']) ?>"><span data-t="call">দোকানে ফোন</span></a><?php endif; if ($o['whatsapp']): ?> <a href="https://wa.me/88<?= e($o['whatsapp']) ?>" rel="noopener">WhatsApp</a><?php endif ?> <a href="o.php?s=<?= e($t['code']) ?>" data-t="again">আরেকটি অর্ডার</a></footer>
<script>window.TRACK=<?= json_encode(['link' => $l, 'csrf' => csrf(), 'bkash' => $o['bkash'], 'nagad' => $o['nagad'], 'payFirst' => (bool)$o['pay_first'], 'job' => public_job($j)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><script src="<?= v('js/order-text.js') ?>"></script><script src="<?= v('js/track.js') ?>"></script></body></html>
