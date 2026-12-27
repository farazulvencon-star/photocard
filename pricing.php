<?php require __DIR__ . '/inc/lib.php'; open_page('দাম', is_on() ? 'আগে ফ্রিতে বানিয়ে দেখুন। নিয়মিত কাজে লাগলে প্যাকেজ নিন।' : 'এখন সবার জন্য ফ্রি।', 'pricing'); $pay = pay_methods(); ?>
<section class="wrap sec" style="padding-top:0"><?php prices() ?></section>
<?php if (is_on() && $pay): ?><section class="tint"><div class="wrap sec"><h2>প্যাকেজ নেওয়ার নিয়ম</h2><ol class="steps"><li><b>টাকা পাঠান</b><span><?= e(implode(', ', array_keys($pay))) ?>-এর যেটি সুবিধা, অ্যাকাউন্ট পেজে দেওয়া নম্বরে।</span></li><li><b>TrxID দিন</b><span>পাঠানোর পর SMS-এ যে লেনদেন নম্বর পাবেন, সেটি ফর্মে বসান।</span></li><li><b>প্যাকেজ চালু</b><span>লেনদেন মিললে প্যাকেজ চালু হয়, অ্যাকাউন্ট পেজেই খবর দেখা যায়।</span></li></ol></div></section><?php endif ?>
<section class="wrap sec"><h2>দাম নিয়ে প্রশ্ন</h2><?php faqs(['count', 'pay', 'late', 'renew', 'mobile']) ?></section>
<?php close_page();
