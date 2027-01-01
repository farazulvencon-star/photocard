-- 002 ফিরিয়ে নেওয়া। আগে ব্যাকআপ নামান। গ্রাহকের সম্মতির অপেক্ষায় থাকা বদলগুলো বাদ যাবে, অর্ডার ও টাকার হিসাব থাকবে।
-- এর পর আগের সংস্করণের কোড লাগবে, নতুন কোডে QR অর্ডার "আপডেট দরকার" দেখাবে।
ALTER TABLE `jobs` DROP COLUMN `rates`;
ALTER TABLE `jobs` DROP COLUMN `ask`;
ALTER TABLE `jobs` DROP COLUMN `browser`;
ALTER TABLE `job_files` DROP COLUMN `hash`;
DELETE FROM `settings` WHERE `k` = 'shop_ver';
