<?php if (!defined('IN_ADMIN')) exit;
$S = settings(true); ?><h1>সাইট</h1><form method="post" class="slim"><?= csrf_field() ?>
<label for="site_name">সাইটের নাম</label><input id="site_name" name="site_name" maxlength="60" required value="<?= e($S['site_name']) ?>">
<label for="notice">নোটিশ (সাইটের ওপরে সবাই দেখবেন, খালি রাখলে দেখাবে না)</label><textarea id="notice" name="notice" rows="2" maxlength="300"><?= e($S['notice']) ?></textarea>
<label for="contact">যোগাযোগের নম্বর বা ইমেইল</label><input id="contact" name="contact" maxlength="120" value="<?= e($S['contact']) ?>">
<label class="tick"><input type="checkbox" name="signup"<?= $S['signup'] === '1' ? ' checked' : '' ?>><span>নতুন অ্যাকাউন্ট খোলা যাবে</span></label>
<label for="signup_per_ip">এক ইন্টারনেট সংযোগ থেকে দিনে কয়টি অ্যাকাউন্ট (০ = সীমা নেই)</label><input id="signup_per_ip" name="signup_per_ip" type="number" min="0" value="<?= e($S['signup_per_ip']) ?>"><p class="note">খুব কম রাখবেন না। মোবাইল ইন্টারনেটে অনেক মানুষ একই সংযোগ ভাগ করেন।</p>
<button class="main" name="do" value="site">সেটিংস সেভ করুন</button></form>
