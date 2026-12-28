<?php
/* টুলস: তালিকা, নিয়ম ও ব্যবহারের হিসাব। ফাইলের কাজ ব্রাউজারে হয়, সার্ভারে শুধু অনুমতি আর গোনা */
const TOOL_CATS = ['pdf' => 'PDF', 'img' => 'ছবি', 'text' => 'লেখা ও ভাষা', 'make' => 'QR ও দোকানের নকশা', 'calc' => 'হিসাব', 'edu' => 'পড়াশোনা'];
/* id => [নাম, বিভাগ, এক লাইনে কাজ, খোঁজার শব্দ, আইকন] */
const TOOLS = [
  'pdf-merge' => ['PDF জোড়া দেওয়া', 'pdf', 'কয়েকটি PDF ও ছবি এক ফাইলে', 'merge join combine একত্র মার্জ', 'M4 3h7v9H4zM13 12h7v9h-7zM15 7h3v3M9 17H6v-3'],
  'pdf-split' => ['PDF ভাগ করা', 'pdf', 'দরকারি পাতা আলাদা করুন', 'split extract পাতা আলাদা স্প্লিট', 'M5 3h14v7H5zM5 14h14v7H5zM3 12h3M9 12h2M14 12h2M19 12h2'],
  'pdf-pages' => ['PDF-এর পাতা সাজানো', 'pdf', 'পাতা আগে-পরে, ঘোরানো ও মোছা', 'organize rotate delete reorder ঘোরান মুছুন', 'M3 4h7v7H3zM14 4h7v7h-7zM3 15h7v6H3zM14 15h7v6h-7z'],
  'pdf-small' => ['PDF-এর KB কমানো', 'pdf', 'আবেদনের জন্য ১০০, ২০০ বা ৫০০ KB', 'compress size reduce কমপ্রেস সাইজ ছোট mb', 'M6 3h9l4 4v14H6zM15 3v4h4M12 9v4M10 11l2 2 2-2M9 17h6'],
  'img-pdf' => ['ছবি থেকে PDF', 'pdf', 'অনেক ছবি এক PDF-এ', 'jpg png image to pdf', 'M3 4h10v8H3zM3 10l3-3 3 3 2-2 2 2M15 8h6v13H9v-6M12 18h6'],
  'pdf-img' => ['PDF থেকে ছবি', 'pdf', 'প্রতি পাতা JPG বা PNG', 'pdf to jpg png image', 'M4 3h8l3 3v5M4 3v14h4M11 13h10v8H11zM11 19l3-3 3 3 2-2 2 2'],
  'pdf-word' => ['PDF থেকে Word', 'pdf', 'বিজয় লেখাও ইউনিকোডে আসে', 'pdf to word docx convert কনভার্ট', 'M5 3h9l5 5v13H5zM14 3v5h5M8 12l1.500 6L12 13l2.500 5L16 12'],
  'pdf-excel' => ['PDF থেকে Excel', 'pdf', 'PDF-এর ছক Excel-এ', 'pdf to excel xlsx table টেবিল', 'M5 3h9l5 5v13H5zM14 3v5h5M8 11h8v7H8zM8 14.500h8M12 11v7'],
  'word-pdf' => ['Word থেকে PDF', 'pdf', 'docx ফাইল PDF করে প্রিন্ট', 'word docx to pdf', 'M4 4h9v10H4zM6 7l1.200 4L8.500 8l1.300 3L11 7M17 8v6M14.500 12l2.500 2.500L19.500 12M9 17h11v4H9z'],
  'pdf-sign' => ['PDF-এ স্বাক্ষর ও সিল', 'pdf', 'স্বাক্ষর, সিল বা লেখা বসান', 'sign signature stamp seal সই সীল', 'M4 20h16M5 16c3-9 6-12 7-9s-5 9-2 9 3-5 5-5-1 5 4 4'],
  'pdf-lock' => ['PDF-এ পাসওয়ার্ড', 'pdf', 'খুলতে পাসওয়ার্ড লাগবে', 'lock protect password encrypt লক', 'M6 11h12v10H6zM8 11V8a4 4 0 0 1 8 0v3M12 15v2'],
  'pdf-unlock' => ['PDF পাসওয়ার্ড তোলা', 'pdf', 'জানা পাসওয়ার্ড দিয়ে খুলে রাখুন', 'unlock remove password আনলক', 'M6 11h12v10H6zM8 11V8a4 4 0 0 1 7.500-2M12 15v2'],
  'pdf-number' => ['PDF-এ পাতার নম্বর', 'pdf', 'বাংলা বা ইংরেজি নম্বর', 'page number পেজ নাম্বার', 'M5 3h14v18H5zM8 7h8M8 11h8M11 17h2'],
  'pdf-mark' => ['PDF-এ জলছাপ', 'pdf', 'লেখা বা লোগো হালকা করে', 'watermark ওয়াটারমার্ক', 'M5 3h14v18H5zM8 17l8-10M8 12l4-5M12 17l4-5'],
  'pdf-nup' => ['এক পাতায় কয়েক পাতা', 'pdf', 'কাগজ বাঁচিয়ে ২, ৪ বা ৯ পাতা', 'nup 2 in 1 4 in 1 booklet কাগজ বাঁচান', 'M4 4h16v16H4zM12 4v16M4 12h16'],
  'pdf-gray' => ['PDF সাদা-কালো করা', 'pdf', 'রঙিন কালি বাঁচিয়ে প্রিন্ট', 'grayscale black white কালো', 'M5 3h14v18H5zM12 8a4 4 0 1 0 0 8zM12 8a4 4 0 0 1 0 8'],
  'job-photo' => ['চাকরির ছবি ও স্বাক্ষর', 'img', '৩০০×৩০০ ও ৩০০×৮০ মাপে', 'teletalk job photo signature 300x300 300x80 আবেদন টেলিটক সই', 'M4 3h10v11H4zM9 9.500a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM5.500 14c0-2 1.500-3 3.500-3s3.500 1 3.500 3M4 18h16v3H4zM17 4v9M15.500 11.500L17 13l1.500-1.500'],
  'img-kb' => ['ছবির KB কমানো', 'img', 'যত KB চান ঠিক তার মধ্যে', 'compress jpg size kb কমপ্রেস সাইজ ছোট', 'M4 5h16v14H4zM4 16l5-5 4 4 2-2 5 4M15 8v3M13.500 9.500L15 11l1.500-1.500'],
  'bg-remove' => ['ছবির পেছন মোছা', 'img', 'পেছন সাদা, নীল বা স্বচ্ছ', 'background remove white ব্যাকগ্রাউন্ড রিমুভ সাদা', 'M12 11a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7zM5 20c0-5 3-7 7-7s7 2 7 7M3 3l2 2M21 3l-2 2M3 11h2M19 11h2'],
  'scan' => ['কাগজ স্ক্যান', 'img', 'মোবাইলের ছবি থেকে সোজা, পরিষ্কার PDF', 'scan document camscanner স্ক্যানার ফটোকপি', 'M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M8 8h8v8H8zM3 12h18'],
  'img-size' => ['ছবির মাপ বদলানো', 'img', 'পিক্সেল বা শতকরা হিসাবে', 'resize pixel width height রিসাইজ সাইজ', 'M4 4h16v16H4zM8 16l8-8M12 8h4v4M12 16H8v-4'],
  'img-crop' => ['ছবি কাটা ও ঘোরানো', 'img', 'পোস্ট, কভার বা পাসপোর্ট অনুপাতে', 'crop rotate ক্রপ', 'M7 2v15h15M2 7h15v15'],
  'sign-clean' => ['স্বাক্ষর পরিষ্কার', 'img', 'কাগজের সই থেকে স্বচ্ছ PNG', 'signature clean transparent সই স্ক্যান', 'M4 19h16M6 15c2-8 5-11 6-8s-4 8-2 8 3-4 5-4 0 4 3 3M18 3l.7 1.600L20.500 5l-1.800.700L18 7.500l-.700-1.800L15.500 5l1.800-.400z'],
  'joint' => ['জয়েন্ট ছবি', 'img', 'দুজনের ছবি পাশাপাশি এক ফ্রেমে', 'joint couple photo যৌথ স্বামী স্ত্রী', 'M3 4h18v16H3zM12 4v16M7.500 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM16.500 11a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM4.500 17c0-2 1-3.500 3-3.500s3 1.500 3 3.500M13.500 17c0-2 1-3.500 3-3.500s3 1.500 3 3.500'],
  'name-photo' => ['ছবির নিচে নাম ও তারিখ', 'img', 'আবেদনের ছবিতে নাম ও তারিখ', 'name date on photo', 'M5 3h14v18H5zM12 10a2.500 2.500 0 1 0 0-5 2.500 2.500 0 0 0 0 5zM8 15c0-2.500 1.500-3.500 4-3.500s4 1 4 3.500M5 15h14M8 18h8'],
  'img-mark' => ['ছবিতে জলছাপ', 'img', 'লেখা বা লোগো, একসঙ্গে অনেক ছবিতে', 'watermark logo ওয়াটারমার্ক লোগো', 'M4 5h16v14H4zM4 15l4-4 4 4M14 15h4M14 12h4'],
  'img-join' => ['ছবি জোড়া', 'img', 'ওপর-নিচ, পাশাপাশি বা ছকে', 'collage join merge কোলাজ', 'M3 4h8v7H3zM13 4h8v11h-8zM3 13h8v7H3zM13 17h8v3h-8z'],
  'img-convert' => ['ছবির ধরন বদলানো', 'img', 'JPG, PNG, WebP', 'convert format jpg png webp কনভার্ট', 'M4 8h13M14 5l3 3-3 3M20 16H7M10 13l-3 3 3 3'],
  'img-tune' => ['ছবি উজ্জ্বল ও স্পষ্ট', 'img', 'আলো, রং ও ধার ঠিক করুন', 'brightness contrast enhance sharpen উজ্জ্বল এডিট', 'M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2'],
  'ocr' => ['ছবি থেকে লেখা', 'text', 'বাংলা ও ইংরেজি, কপি বা Word', 'ocr image to text টেক্সট স্ক্যান', 'M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M8 9h8M12 9v7'],
  'bijoy-uni' => ['বিজয় থেকে ইউনিকোড', 'text', 'SutonnyMJ লেখা ফেসবুক ও ওয়েবে', 'bijoy to unicode converter avro কনভার্টার অভ্র', 'M3 5h8v8H3zM13 11h8v8h-8zM14 5h4v3M10 19H6v-3'],
  'uni-bijoy' => ['ইউনিকোড থেকে বিজয়', 'text', 'অভ্রর লেখা SutonnyMJ-তে', 'unicode to bijoy converter avro কনভার্টার অভ্র', 'M13 5h8v8h-8zM3 11h8v8H3zM10 5H6v3M14 19h4v-3'],
  'num-word' => ['টাকা কথায়', 'text', 'অঙ্ক দিলে বাংলা ও ইংরেজি কথায়', 'number to words amount taka সংখ্যা অঙ্ক', 'M4 6h16v12H4zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM7 9v.010M17 15v.010'],
  'text-clean' => ['লেখা গোছানো', 'text', 'ভাঙা লাইন, বাড়তি ফাঁকা, সংখ্যা ও ইমোজি', 'clean text emoji digit convert সংখ্যা বদল', 'M4 6h16M4 11h11M4 16h7M15 18l2 2 4-5'],
  'word-count' => ['শব্দ গোনা', 'text', 'শব্দ, অক্ষর, বাক্য ও পড়ার সময়', 'word character count গণনা', 'M4 6h16M4 10h16M4 14h8M15 14v6M18 14v6M14 16h6M14 18h6'],
  'read-aloud' => ['লেখা শোনা', 'text', 'ডিভাইসের কণ্ঠে পড়ে শোনায়', 'text to speech voice read ভয়েস', 'M4 9v6h4l5 4V5L8 9zM16 9a4 4 0 0 1 0 6M18.500 6.500a8 8 0 0 1 0 11'],
  'qr-make' => ['QR কোড বানানো', 'make', 'লিংক, ওয়াই-ফাই, নম্বর বা কার্ড', 'qr code generator wifi whatsapp কিউআর', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2M14 19h2M19 18v2'],
  'qr-read' => ['QR কোড পড়া', 'make', 'ছবি বা ক্যামেরা থেকে', 'qr scan reader কিউআর স্ক্যান', 'M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M8 8h3v3H8zM13 13h3v3h-3zM13 8h3M8 14v2'],
  'barcode' => ['বারকোড লেবেল', 'make', 'নাম ও দামসহ এ৪ পাতা ভরে', 'barcode label sticker স্টিকার', 'M4 5v14M7 5v14M10 5v14M12 5v14M16 5v14M18 5v14M20.500 5v14'],
  'visiting' => ['ভিজিটিং কার্ড', 'make', '৪ নকশা, ছাপার মাপে', 'visiting business card বিজনেস', 'M3 6h18v12H3zM3 6h5v12M11 10h7M11 14h5'],
  'letterhead' => ['প্যাড ও লেটারহেড', 'make', 'প্রতিষ্ঠানের নামসহ এ৪ প্যাড', 'letterhead pad লেটার প্যাড', 'M5 3h14v18H5zM8 6h8M5 9h14M8 13h8M8 16h5'],
  'rate-chart' => ['মূল্য তালিকা', 'make', 'দোকানে টাঙানোর এ৪ বা এ৩ পোস্টার', 'price list rate chart poster দাম রেট', 'M5 3h14v18H5zM5 8h14M8 12h4M15 12h1M8 16h4M15 16h1'],
  'seal' => ['প্রতিষ্ঠানের সিল', 'make', 'নিজের দোকান বা প্রতিষ্ঠানের জন্য', 'seal stamp round সীল গোল', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 17a5 5 0 1 0 0-10 5 5 0 0 0 0 10zM10 12h4'],
  'age' => ['বয়স হিসাব', 'calc', 'বিজ্ঞপ্তির তারিখে বছর, মাস, দিন', 'age calculator জন্মতারিখ', 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4M12 13v3l2 1.500'],
  'date-diff' => ['তারিখের হিসাব', 'calc', 'মাঝে কত দিন, বা কত দিন পর', 'date difference days দিন গণনা', 'M4 6h16v15H4zM4 10h16M8 3v4M16 3v4M8 15h8M14 13l2 2-2 2'],
  'land' => ['জমির মাপ', 'calc', 'শতক, কাঠা, বিঘা, একর ও দাম', 'land katha bigha decimal acre শতাংশ জমি', 'M3 18l5-13 6 3 7-2-3 14-8-3zM8 5l2 12'],
  'gold' => ['সোনার হিসাব', 'calc', 'ভরি, আনা, রতি, গ্রাম ও দাম', 'gold vori ana roti স্বর্ণ গহনা', 'M8 11h8l2 7H6zM4 18h16M10 11l1-5h2l1 5M12 2v1.500'],
  'emi' => ['কিস্তির হিসাব', 'calc', 'মাসিক কিস্তি ও পুরো ছক', 'loan emi instalment interest ঋণ লোন সুদ', 'M3 6h18v12H3zM3 10h18M7 14h4M15 14h2'],
  'gpa' => ['জিপিএ হিসাব', 'calc', 'নম্বর থেকে গ্রেড ও জিপিএ', 'gpa grade result ফলাফল রেজাল্ট', 'M12 4L2 9l10 5 10-5zM6 11v5c3 3 9 3 12 0v-5M22 9v6'],
  'omr' => ['OMR শিট', 'edu', '২৫ থেকে ১০০ প্রশ্নের উত্তরপত্র', 'omr answer sheet mcq উত্তরপত্র বৃত্ত', 'M5 3h14v18H5zM9 8h.010M12 8h.010M15 8h.010M9 12h.010M12 12h.010M15 12h.010M9 16h.010M12 16h.010M15 16h.010'],
  'question' => ['প্রশ্নপত্র', 'edu', 'লিখে দিলেই দুই কলামে সাজানো', 'question paper mcq পরীক্ষা কোচিং', 'M5 3h14v18H5zM10 8.500a2 2 0 1 1 2.500 2c-.500.200-.500.500-.500 1.500M12 15v.010'],
];
const TOOL_POP = ['pdf-small', 'img-kb', 'job-photo', 'bg-remove', 'scan', 'ocr', 'bijoy-uni', 'pdf-merge', 'pdf-word', 'qr-make'];
const TOOL_RULES = ['all' => 'সবাই, লগইন ছাড়াই', 'login' => 'অ্যাকাউন্ট থাকলেই, বিনা মূল্যে', 'limit' => 'দিনে কয়েকবার ফ্রি, তারপর প্যাকেজ', 'premium' => 'শুধু প্যাকেজ কেনা থাকলে'];
function tools_off(): array { return array_filter(explode(',', setting('tools_off'))); }
function tools(bool $all = false): array { return $all ? TOOLS : array_diff_key(TOOLS, array_flip(tools_off())); }
/* কোন টুলের কোড কোন ফাইলে */
function tool_file(string $id): string { return $id === 'ocr' ? 'img' : (['pdf' => 'pdf', 'img' => 'img', 'text' => 'text', 'calc' => 'text', 'make' => 'make', 'edu' => 'make'][TOOLS[$id][1]]); }
function tool_icon(string $id): void { ?><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= TOOLS[$id][4] ?>"/></svg><?php }
function tool_items(array $T): void { ?><ul class="tlist"><?php foreach ($T as $id => $t): ?><li data-cat="<?= $t[1] ?>" data-find="<?= e("$t[0] $t[2] $t[3] " . TOOL_CATS[$t[1]]) ?>"><a href="tool.php?t=<?= $id ?>"><?php tool_icon($id) ?><span><b><?= $t[0] ?></b><?= $t[2] ?></span></a></li><?php endforeach ?></ul><?php }
function need_tools(): void {
  db()->exec("CREATE TABLE IF NOT EXISTS `tool_uses` (`tool` VARCHAR(30) NOT NULL, `day` DATE NOT NULL, `n` INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (`tool`, `day`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
  db()->exec("CREATE TABLE IF NOT EXISTS `tool_days` (`user_id` INT UNSIGNED NOT NULL, `day` DATE NOT NULL, `n` INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (`user_id`, `day`), CONSTRAINT `fk_tooldays_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
/* একবার নামানো, কপি বা প্রিন্টের অনুমতি */
function tool_use(?array $u, string $id): array {
  need_tools(); $admin = $u && $u['role'] === 'admin'; $r = setting('tools_rule'); $day = date('Y-m-d'); $left = null;
  if (!isset(tools($admin)[$id])) return ['ok' => false, 'why' => 'off'];
  if (!$admin && $r !== 'all') { if (!$u) return ['ok' => false, 'why' => 'login'];
    if (setting('premium_on') === '1' && !is_premium($u)) { if ($r === 'premium') return ['ok' => false, 'why' => 'premium'];
      if ($r === 'limit') { $max = max(0, (int)setting('tools_free')); q('INSERT IGNORE INTO tool_days (user_id, day, n) VALUES (?, ?, 0)', [$u['id'], $day]); if (!q('UPDATE tool_days SET n = n + 1 WHERE user_id = ? AND day = ? AND n < ?', [$u['id'], $day, $max])->rowCount()) return ['ok' => false, 'why' => 'limit', 'max' => $max]; $left = $max - (int)val('SELECT n FROM tool_days WHERE user_id = ? AND day = ?', [$u['id'], $day]); } } }
  q('INSERT INTO tool_uses (tool, day, n) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE n = n + 1', [$id, $day]); return ['ok' => true, 'left' => $left];
}
function tools_text(): string { return ['all' => 'টুল ব্যবহার করতে অ্যাকাউন্ট লাগে না।', 'login' => 'সব টুল অ্যাকাউন্ট থাকলেই ফ্রি।', 'limit' => 'টুল দিনে ' . bn(setting('tools_free')) . ' বার ফ্রি, প্যাকেজ নিলে যত খুশি।', 'premium' => 'টুল প্যাকেজের সঙ্গে।'][setting('premium_on') === '1' || setting('tools_rule') === 'all' ? setting('tools_rule') : 'login'] ?? ''; }
