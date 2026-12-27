<?php
/* ফোনে খুললে অ্যাপ নামানো ও সাইটের সঙ্গে জোড়া দেওয়ার পেজ। সংযোগের কোড ঠিকানার # অংশে থাকে, তাই সার্ভারের লগে যায় না। */
require __DIR__ . '/inc/lib.php';
$apk = is_file(__DIR__ . '/app/payment-app.apk'); page_top('পেমেন্ট অ্যাপ জোড়া দিন'); ?>
<p>এই পেজটি সেই অ্যান্ড্রয়েড ফোনে খুলুন, যেখানে বিকাশ, নগদ বা রকেটের টাকা আসার SMS আসে।</p>
<section><h2>প্রথমে অ্যাপ বসান</h2><?php if ($apk): ?><p>ফোন অনুমতি চাইলে এই ব্রাউজার থেকে অ্যাপ বসানোর অনুমতি দিন। অ্যাপটি SMS পড়ে বলে Play Protect সতর্ক করতে পারে।</p><p><a class="btn" href="app/payment-app.apk" download>অ্যাপ নামান</a></p><?php else: ?><p>সাইটের app ফোল্ডারে payment-app.apk নেই।</p><?php endif ?></section>
<section><h2>তারপর জোড়া দিন</h2><div id="yes" hidden><p><a class="btn main" id="go">অ্যাপে জোড়া দিন</a></p><p class="note">বোতামে কাজ না হলে কোডটি কপি করে অ্যাপে বসান।</p><textarea id="code" rows="4" readonly aria-label="সংযোগের কোড"></textarea><button type="button" id="copy">কোড কপি করুন</button></div><p id="no">অ্যাডমিন প্যানেলের "অটো ভেরিফাই" থেকে ফোন যোগ করে সেখানকার QR কোড এই ফোন দিয়ে স্ক্যান করুন।</p></section>
<script>{const c=location.hash.slice(1);if(/^[\w-]{40,}$/.test(c)){document.getElementById('yes').hidden=false;document.getElementById('no').hidden=true;document.getElementById('go').href='photocardpay://pair/'+c;const t=document.getElementById('code');t.value=c;document.getElementById('copy').onclick=async e=>{try{await navigator.clipboard.writeText(c)}catch{t.select();document.execCommand('copy')}e.target.textContent='কপি হয়েছে'}}}</script>
<?php page_end();
