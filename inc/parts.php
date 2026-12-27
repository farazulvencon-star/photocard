<?php
/* একাধিক পেজে ব্যবহার হওয়া অংশ */
function is_on(): bool { return setting('premium_on') === '1'; }
function live_templates(): array { return array_filter(templates(), fn($id) => tpl_rule($id) !== 'off', ARRAY_FILTER_USE_KEY); }
function free_text(): string { $p = ['day' => 'প্রতিদিন ', 'month' => 'প্রতি মাসে '][setting('free_period')] ?? ''; return is_on() ? $p . bn(setting('free_limit')) . 'টি কার্ড' : 'যত খুশি কার্ড'; }
function join_link(): string { return me() ? 'card.php' : (setting('signup') === '1' ? 'register.php' : 'login.php'); }
function card_scripts(): void { foreach (['engine', 'templates', 'templates-fb', 'templates-more', 'samples', 'home'] as $j) echo '<script src="' . v("js/$j.js") . '"></script>'; }
function gallery(int $max = 0): void { $T = live_templates(); $C = template_cats();
  if ($max) { $T = array_intersect_key(array_flip(['fade', 'tvbar', 't-curve', 'f-box', 'q-bub', 'p-pola', 'b-red', 'n-circle']), $T) + $T; $T = array_slice($T, 0, $max, true); $N = templates(); foreach ($T as $id => &$n) $n = $N[$id]; unset($n); } ?>
<div class="gal"><?php foreach ($T as $id => $n): ?><a href="card.php?tpl=<?= e($id) ?>" data-cat="<?= e($C[$id] ?? 'news') ?>"><canvas data-t="<?= e($id) ?>" width="600" height="600" aria-hidden="true"></canvas><?= e($n) ?><?php if (is_on() && tpl_rule($id) === 'premium'): ?><small>প্রিমিয়াম</small><?php endif ?></a><?php endforeach ?></div><?php }
function prices(): void { $plans = is_on() ? rows('SELECT * FROM plans WHERE active = 1 ORDER BY sort, price') : []; ?>
<div class="prices"><article><h3>ফ্রি</h3><div class="amt">৳০</div><ul><li><?= e(free_text()) ?></li><li>সব মাপ: পোস্ট, পোর্ট্রেট, স্টোরি</li><li>নিজের লোগো ও রং</li></ul><a class="ghost" href="<?= join_link() ?>"><?= me() ? 'কার্ড বানান' : 'শুরু করুন' ?></a></article>
<?php foreach ($plans as $p): ?><article><h3><?= e($p['name']) ?></h3><div class="amt"><?= taka($p['price']) ?></div><ul><li><?= $p['cards'] ? num($p['cards']) . 'টি কার্ড' : 'কার্ডের সীমা নেই' ?></li><li>মেয়াদ <?= bn($p['days']) ?> দিন</li><?php if (in_array('premium', array_map('tpl_rule', array_keys(live_templates())), true)): ?><li>প্রিমিয়াম টেমপ্লেটসহ</li><?php endif; if ($p['info'] && $p['cards']): ?><li><?= e($p['info']) ?></li><?php endif ?></ul><a class="go" href="<?= me() ? 'account.php' : join_link() ?>">এই প্যাকেজ নিন</a></article><?php endforeach ?></div><?php }
function faqs(array $only = []): void {
  $pay = pay_methods(); $F = ['mobile' => ['মোবাইলে কার্ড বানানো যাবে?', 'হ্যাঁ। ফোনের ব্রাউজারেই পুরো কাজ করা যায়, আলাদা অ্যাপ লাগে না।'], 'logo' => ['নিজের লোগো ও রং ব্যবহার করা যাবে?', 'যাবে। একবার দিলে অ্যাকাউন্টে জমা থাকে, পরের কার্ডে নিজে থেকেই আসে।'], 'photo' => ['আমার ছবি কি আপনাদের কাছে থাকে?', 'না। খবরের ছবি আপনার ডিভাইসেই থাকে। লোগো ও কার্ডের লেখা অ্যাকাউন্টে জমা থাকে।']];
  $F += ['doc' => ['দোকানের কাগজ কীভাবে বানাব?', '"দোকানের কাজ" থেকে কাগজ বাছুন, গ্রাহকের তথ্য লিখুন বা পেস্ট করুন, তারপর প্রিন্ট চাপুন। কাগজের যেকোনো লেখায় চাপ দিয়ে সরাসরি বদলানো যায়।'], 'stamp' => ['স্ট্যাম্পে ছাপলে লেখা ছবির ওপর উঠে যায়, কী করব?', 'কাগজ বানানোর পেজে "ওপরে ফাঁকা থাকবে" মাপটি আপনার স্ট্যাম্পের সঙ্গে মিলিয়ে নিন। প্রিন্টের সময় Scale ১০০% ও Margins None রাখুন। আগে সাদা কাগজে ছেপে মিলিয়ে দেখুন।'], 'priv' => ['গ্রাহকের তথ্য কোথায় থাকে?', 'লেখার সময় আপনার ব্রাউজারেই থাকে। "জমা রাখুন" চাপলে তবেই আপনার অ্যাকাউন্টে জমা হয়, আর যেকোনো সময় মুছতে পারেন।']];
  if (is_on()) { $F['count'] = ['কোনটিকে নতুন কার্ড ধরা হয়?', 'একই শিরোনামের কার্ড ২৪ ঘণ্টার মধ্যে অন্য মাপে বা অন্য টেমপ্লেটে নামালে নতুন করে গোনা হয় না।'];
    if ($pay) { $F['pay'] = ['টাকা কীভাবে দেব?', implode(', ', array_keys($pay)) . ' দিয়ে টাকা পাঠিয়ে অ্যাকাউন্ট পেজে লেনদেন নম্বর (TrxID) দিন। যাচাই হলে প্যাকেজ চালু হয়।']; $F['late'] = ['টাকা পাঠিয়েছি, প্যাকেজ চালু হয়নি কেন?', 'অ্যাকাউন্ট পেজে "পেমেন্টের খবর" দেখুন। TrxID বা নম্বর ভুল হলে বাতিল করে আবার জমা দিন। তাতেও না হলে যোগাযোগ করুন।']; }
    $F['renew'] = ['মেয়াদ থাকতে আবার কিনলে কী হবে?', 'আগের বাকি দিনের সঙ্গে নতুন দিন যোগ হয়।']; }
  $F['others'] = ['অন্য সংবাদমাধ্যমের নামে কার্ড বানানো যাবে?', 'না। শুধু নিজের প্রতিষ্ঠানের নাম ও লোগো ব্যবহার করুন। অন্যের নামে কার্ড বানালে অ্যাকাউন্ট বন্ধ হতে পারে।'];
  echo '<div class="faq">'; foreach ($F as $k => [$q, $a]) if (!$only || in_array($k, $only, true)) echo '<details><summary>' . e($q) . '</summary><p>' . e($a) . '</p></details>'; echo '</div>';
}
function cta_band(): void { ?><section class="tint"><div class="wrap sec last"><h2>প্রথম কার্ডটি এখনই বানিয়ে দেখুন</h2><p class="sub">অ্যাকাউন্ট ছাড়াই নকশা করে দেখা যায়, নামানোর সময় লগইন লাগবে।</p><div class="cta"><a class="go" href="card.php">কার্ড বানান</a></div></div></section><?php }
function open_page(string $title, string $lead, string $on): void { head($title . ' | ' . setting('site_name'), ['home'], $lead); echo '<body>'; site_header($on); echo '<main><section class="wrap phead"><h1>' . e($title) . '</h1><p>' . e($lead) . '</p></section>'; }
function close_page(bool $cards = false): void { echo '</main>'; site_footer(); if ($cards) card_scripts(); echo '</body></html>'; }

/* যোগাযোগের বার্তার টেবিল; আগের ডেটাবেজেও SQL আবার না তুলেই চলে */
function need_messages(): void { db()->exec("CREATE TABLE IF NOT EXISTS `messages` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `user_id` INT UNSIGNED NULL, `name` VARCHAR(80) NOT NULL, `contact` VARCHAR(120) NOT NULL, `body` VARCHAR(2000) NOT NULL, `seen` TINYINT NOT NULL DEFAULT 0, `created_at` DATETIME NOT NULL, KEY `seen` (`seen`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"); }
