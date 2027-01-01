-- QR প্রিন্ট অর্ডার পুরোপুরি ফিরিয়ে নেওয়া। শুধু এই ৭টি নতুন টেবিল মোছে, পুরোনো কিছু ছোঁয় না।
-- আগে অ্যাডমিন > দোকান > ব্যাকআপ নামিয়ে রাখুন। এতে সব দোকান, অর্ডার ও আয়ের হিসাব মুছে যাবে।
-- phpMyAdmin > আপনার ডেটাবেজ > Import থেকে এই ফাইলটি চালান।
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `job_payments`;
DROP TABLE IF EXISTS `job_files`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `shop_prices`;
DROP TABLE IF EXISTS `tenant_members`;
DROP TABLE IF EXISTS `tenants`;
DELETE FROM `settings` WHERE `k` IN ('shop_on', 'shop_rule', 'shop_file_mb', 'shop_files', 'shop_space_mb', 'shop_secret', 'shop_ver', 'shop_counter');
