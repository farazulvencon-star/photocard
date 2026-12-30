<?php require __DIR__ . '/inc/lib.php'; if (preg_match('#^(.*)/o/([a-z0-9]{6,12})/?$#', (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), $m)) go($m[1] . '/o.php?s=' . $m[2]); // ছোট লিংক, রিডাইরেক্ট বন্ধ থাকলেও
 http_response_code(404); $BASE = site_url() . '/'; open_page('পেজটি পাওয়া যায়নি', 'ঠিকানাটি ভুল হতে পারে, অথবা পেজটি সরানো হয়েছে।', ''); ?>
<section class="wrap sec" style="padding-top:0"><div class="cta"><a class="go" href="index.php">হোমপেজ</a><a class="ghost" href="card.php">কার্ড বানান</a></div></section>
<?php close_page();
