-- QR অর্ডার, দ্বিতীয় ধাপ: শুধু QR অর্ডারের নিজের টেবিলে নতুন ঘর। পুরোনো ১৫টি টেবিল ছোঁয় না।
-- আগের অর্ডার যেমন আছে তেমনই থাকে; নতুন ঘরগুলো খালি থাকতে পারে। ফিরিয়ে নিতে: 002-consent-down.sql
ALTER TABLE `jobs` ADD COLUMN `rates` TEXT NULL COMMENT 'অর্ডারের সময়ের প্রিন্টের দাম (JSON)';
ALTER TABLE `jobs` ADD COLUMN `ask` TEXT NULL COMMENT 'গ্রাহকের সম্মতির অপেক্ষায় থাকা বদল (JSON)';
ALTER TABLE `jobs` ADD COLUMN `browser` CHAR(40) NULL COMMENT 'একই ব্রাউজার চেনার কোড (হ্যাশ)';
ALTER TABLE `job_files` ADD COLUMN `hash` CHAR(64) NULL COMMENT 'একই ফাইল চেনার কোড (SHA-256)';
ALTER TABLE `audit_logs` MODIFY COLUMN `info` VARCHAR(700) NOT NULL DEFAULT '';
