<?php
require __DIR__ . '/inc/lib.php';
$u = me(); $q = $u ? quota($u) : ['left' => null, 'premium' => false];
$open = $u && isset($_GET['card']) ? row('SELECT data FROM cards WHERE id = ? AND user_id = ?', [(int)$_GET['card'], $u['id']]) : null;
$me = ['uid' => $u ? (int)$u['id'] : 0, 'brand' => $u ? brand((int)$u['id']) : null, 'open' => $open && $open['data'] ? json_decode($open['data'], true) : null,
  'user' => $u['name'] ?? null, 'left' => $q['left'], 'premium' => $q['premium'], 'limited' => setting('premium_on') === '1', 'period' => setting('free_period'), 'watermark' => setting('watermark') === '1',
  'signup' => setting('signup') === '1', 'site' => setting('site_name'), 'csrf' => csrf(), 'tpl' => is_string($_GET['tpl'] ?? null) ? $_GET['tpl'] : '', 'rules' => (object)(json_decode(setting('tpl_rules'), true) ?: [])];
head('কার্ড বানান | ' . setting('site_name'), ['style']);
?><body class="app">
<?php site_header('card') ?>
<main class="editor">
  <section class="stage" aria-label="কার্ডের প্রিভিউ">
    <div class="sizes" role="group" aria-label="কার্ডের মাপ" id="sizes"></div>
    <div class="frame"><canvas id="card" width="1080" height="1080" role="img" aria-label="তৈরি হওয়া ফটোকার্ড"></canvas></div>
    <p id="hint">ছবির জায়গা ঠিক করতে কার্ডের ওপর আঙুল বা মাউস দিয়ে টানুন</p>
  </section>

  <section class="picker" aria-labelledby="tplh">
    <h2 id="tplh">টেমপ্লেট</h2>
    <div class="chips" id="cats" role="group" aria-label="বিভাগ"></div>
    <div class="tpls" id="tpls"></div>
  </section>

  <form id="form" autocomplete="off">
    <div class="ftabs" role="tablist" aria-label="কার্ডের অংশ"><button type="button" role="tab" data-t="news">খবর</button><button type="button" role="tab" data-t="photo">ছবি</button><button type="button" role="tab" data-t="brand">প্রতিষ্ঠান</button><button type="button" role="tab" data-t="look">রং</button></div>
    <fieldset data-p="news">
      <legend>খবর</legend>
      <label for="title">শিরোনাম</label>
      <textarea id="title" rows="3" maxlength="220"></textarea>
      <div class="row under"><button type="button" class="mini" id="mark">বাছাই করা শব্দ হাইলাইট</button><small>বা শব্দের দুই পাশে * দিন</small></div>
      <p class="warn" id="warn" role="status" hidden>শিরোনাম পুরোটা ধরছে না। লেখা কমান বা মাপ বদলান।</p>
      <div class="only" data-need="number"><label for="number">বড় সংখ্যা</label><input id="number" maxlength="16"></div>
      <div class="only two" data-need="person"><div><label for="person">বক্তার নাম</label><input id="person" maxlength="60"></div><div><label for="role">পরিচয়</label><input id="role" maxlength="80"></div></div>
      <div class="only" data-need="cta"><label for="cta">ছোট বোতামের লেখা</label><input id="cta" maxlength="34"></div>
      <div class="hideq"><label for="sub">ছোট লেখা (না দিলেও চলে)</label><input id="sub" maxlength="140"></div>
      <div class="two"><div class="hideq"><label for="tag">বিভাগ বা ট্যাগ</label><input id="tag" maxlength="30" list="tags"><datalist id="tags"><option>ব্রেকিং নিউজ<option>সারাদেশ<option>রাজনীতি<option>খেলা<option>আন্তর্জাতিক<option>অর্থনীতি<option>বিনোদন<option>শিক্ষা<option>মতামত<option>বিশেষ প্রতিবেদন</datalist></div>
      <div><label for="date">তারিখ</label><input id="date" type="date"></div></div>
      <label class="tick"><input type="checkbox" id="showDate"> কার্ডে তারিখ দেখান</label>
      <label for="url">খবরের লিংক (না দিলেও চলে)</label>
      <input id="url" type="url" inputmode="url" placeholder="https://">
      <label class="tick"><input type="checkbox" id="qr"> লিংকের QR কোড বসান, পাঠক স্ক্যান করে আসল খবর মিলিয়ে নিতে পারবেন</label>
    </fieldset>

    <p class="note nophoto" hidden>এই টেমপ্লেটে ছবি লাগে না। অন্য টেমপ্লেট বাছলে এখানে ছবি দিতে পারবেন।</p>
    <fieldset class="photos" data-p="photo">
      <legend>ছবি</legend>
      <div class="drop" id="drop1"><label class="pick" for="photo1"><b>খবরের ছবি বাছুন</b><span>JPG, PNG বা WebP</span></label><input type="file" id="photo1" accept="image/*"></div>
      <label for="zoom1">ছবি বড় করুন</label><input type="range" id="zoom1" min="1" max="3" step="0.02" value="1">
      <div class="only" data-need="second">
        <div class="drop" id="drop2"><label class="pick" for="photo2"><b>দ্বিতীয় ছবি বাছুন</b><span>দুই ছবির টেমপ্লেটের জন্য</span></label><input type="file" id="photo2" accept="image/*"></div>
        <label for="zoom2">দ্বিতীয় ছবি বড় করুন</label><input type="range" id="zoom2" min="1" max="3" step="0.02" value="1">
      </div>
      <label for="credit">ছবির কৃতজ্ঞতা</label><input id="credit" maxlength="50" placeholder="যেমন: আলোকচিত্রীর নাম">
    </fieldset>

    <fieldset data-p="brand">
      <legend>আপনার প্রতিষ্ঠান</legend>
      <p class="note"><?= $u ? 'একবার দিলেই অ্যাকাউন্টে জমা থাকবে, যেকোনো ডিভাইসে লগইন করলে পাবেন।' : 'অ্যাকাউন্ট খুললে এগুলো জমা থাকবে, যেকোনো ডিভাইসে পাবেন।' ?></p>
      <div class="logo"><div class="drop" id="dropl"><label class="pick" for="logo"><b>লোগো বাছুন</b><span>স্বচ্ছ PNG বা SVG ভালো</span></label><input type="file" id="logo" accept="image/*"></div><button type="button" class="mini" id="nologo" hidden>লোগো সরান</button></div>
      <label for="name">প্রতিষ্ঠানের নাম (লোগো না থাকলে দেখাবে)</label><input id="name" maxlength="40">
      <div class="two">
        <div><label for="web">ওয়েবসাইট</label><input id="web" maxlength="40"></div>
        <div><label for="facebook">Facebook</label><input id="facebook" maxlength="40"></div>
        <div><label for="youtube">YouTube</label><input id="youtube" maxlength="40"></div>
        <div><label for="instagram">Instagram</label><input id="instagram" maxlength="40"></div>
        <div><label for="x">X</label><input id="x" maxlength="40"></div>
        <div><label for="tiktok">TikTok</label><input id="tiktok" maxlength="40"></div>
      </div>
      <p class="note">একই নাম একাধিক ঘরে দিলে আইকনগুলো পাশাপাশি বসে, নাম একবারই দেখায়।</p>
    </fieldset>

    <fieldset data-p="look">
      <legend>রং ও অক্ষর</legend>
      <div class="pal" id="pal" role="group" aria-label="রঙের জোড়া"></div>
      <div class="two"><div><label for="primary">মূল রং</label><input type="color" id="primary"></div><div><label for="accent">হাইলাইট রং</label><input type="color" id="accent"></div></div>
      <div class="fonts" id="fonts" role="group" aria-label="শিরোনামের অক্ষর"></div>
      <label for="scale">শিরোনামের মাপ</label><input type="range" id="scale" min="0.6" max="1.4" step="0.05">
    </fieldset>
    <p class="note foot">শুধু নিজের প্রতিষ্ঠানের নাম ও লোগো ব্যবহার করুন। খবরের ছবি আপনার ডিভাইসেই থাকে। লোগো, প্রতিষ্ঠানের তথ্য ও নামানো কার্ডের লেখা আপনার অ্যাকাউন্টে জমা থাকে। <button type="button" class="link" id="reset">খবরের ঘরগুলো খালি করুন</button></p>
  </form>
</main>

<div class="bar">
  <span id="msg" role="status"></span>
  <button type="button" id="share" hidden>শেয়ার</button>
  <button type="button" id="jpg">JPG</button>
  <button type="button" id="png" class="main">PNG ডাউনলোড</button>
</div>

<script src="<?= v('js/qrcode.js') ?>"></script>
<script src="<?= v('js/engine.js') ?>"></script>
<script src="<?= v('js/templates.js') ?>"></script>
<script src="<?= v('js/templates-fb.js') ?>"></script>
<script src="<?= v('js/templates-more.js') ?>"></script>
<script src="<?= v('js/samples.js') ?>"></script>
<script>window.CARD_ME = <?= json_encode($me, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= v('js/gate.js') ?>"></script>
<script src="<?= v('js/app.js') ?>"></script>
</body>
</html>
