-- ফটোকার্ড মেকার: পূর্ণ ডেটাবেজ
-- phpMyAdmin-এ বাঁ পাশ থেকে নিজের ডেটাবেজ বেছে Import থেকে এই ফাইল দিন।
-- আগের সংস্করণ বসানো থাকলেও আবার Import করা নিরাপদ: পুরোনো তথ্য মোছে না, শুধু নতুন টেবিল যোগ হয়।
-- MySQL 5.7+ ও MariaDB 10.3+ এ চলে।

SET NAMES utf8mb4;

-- সাইটের সেটিংস (অ্যাডমিন প্যানেল থেকে বদলায়)
CREATE TABLE IF NOT EXISTS `settings` (
  `k` VARCHAR(64) NOT NULL,
  `v` TEXT NOT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ইউজার ও অ্যাডমিন
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `login` VARCHAR(120) NOT NULL COMMENT 'মোবাইল নম্বর বা ইমেইল',
  `pass` VARCHAR(255) NOT NULL COMMENT 'password_hash()',
  `role` VARCHAR(10) NOT NULL DEFAULT 'user' COMMENT 'user, admin',
  `status` VARCHAR(10) NOT NULL DEFAULT 'active' COMMENT 'active, blocked',
  `free_limit` INT NULL COMMENT 'NULL = সবার জন্য যা ঠিক করা',
  `bonus` INT NOT NULL DEFAULT 0,
  `premium_from` DATETIME NULL,
  `premium_until` DATETIME NULL,
  `premium_cards` INT NOT NULL DEFAULT 0 COMMENT '0 = সীমা নেই',
  `plan_name` VARCHAR(80) NULL,
  `note` VARCHAR(500) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL,
  `last_seen` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `login` (`login`),
  KEY `created_at` (`created_at`),
  KEY `premium_until` (`premium_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- প্রতিটি ইউজারের প্রতিষ্ঠানের নাম, লোগো, রং ও সোশ্যাল মিডিয়া
CREATE TABLE IF NOT EXISTS `brands` (
  `user_id` INT UNSIGNED NOT NULL,
  `data` TEXT NOT NULL COMMENT 'JSON',
  `logo` MEDIUMTEXT NULL COMMENT 'data URL',
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `fk_brands_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- প্রিমিয়াম প্যাকেজ
CREATE TABLE IF NOT EXISTS `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `price` INT UNSIGNED NOT NULL COMMENT 'টাকা',
  `days` INT UNSIGNED NOT NULL,
  `cards` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = সীমা নেই',
  `info` VARCHAR(200) NOT NULL DEFAULT '',
  `active` TINYINT NOT NULL DEFAULT 1,
  `sort` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- পেমেন্টের আবেদন
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `plan_name` VARCHAR(80) NOT NULL,
  `price` INT UNSIGNED NOT NULL,
  `days` INT UNSIGNED NOT NULL,
  `cards` INT UNSIGNED NOT NULL,
  `method` VARCHAR(40) NOT NULL,
  `sender` VARCHAR(30) NOT NULL,
  `trx` VARCHAR(40) NOT NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'pending' COMMENT 'pending, approved, rejected',
  `reason` VARCHAR(200) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL,
  `decided_at` DATETIME NULL,
  `decided_by` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `trx` (`trx`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- নামানো কার্ড; data-তে কার্ডের লেখা ও নকশা থাকে, তাই আবার খোলা যায়
CREATE TABLE IF NOT EXISTS `cards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(240) NOT NULL,
  `hash` CHAR(64) NOT NULL,
  `tpl` VARCHAR(30) NOT NULL,
  `source` VARCHAR(10) NOT NULL COMMENT 'free, bonus, premium, open, old',
  `data` TEXT NULL COMMENT 'JSON',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_time` (`user_id`, `created_at`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `fk_cards_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ভুল লগইন ও নতুন অ্যাকাউন্টের হিসাব (দুই দিন পর মুছে যায়)
CREATE TABLE IF NOT EXISTS `attempts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind` VARCHAR(10) NOT NULL,
  `who` VARCHAR(140) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `kind_who` (`kind`, `who`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- অ্যাডমিনরা কে কী বদলেছেন
CREATE TABLE IF NOT EXISTS `logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `action` VARCHAR(300) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- যে ফোন টাকা আসার SMS পাঠায়
CREATE TABLE IF NOT EXISTS `devices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `secret` CHAR(64) NOT NULL COMMENT 'স্বাক্ষর মেলানোর চাবি',
  `active` TINYINT NOT NULL DEFAULT 1,
  `battery` TINYINT NULL,
  `waiting` INT NOT NULL DEFAULT 0 COMMENT 'ফোনে জমে থাকা SMS',
  `last_seen` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- আসা টাকার SMS
CREATE TABLE IF NOT EXISTS `incoming` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_id` INT UNSIGNED NOT NULL,
  `hash` CHAR(64) NOT NULL COMMENT 'একই SMS দুবার জমা ঠেকায়',
  `sender` VARCHAR(40) NOT NULL,
  `body` VARCHAR(1000) NOT NULL,
  `method` VARCHAR(40) NOT NULL DEFAULT '',
  `amount` DECIMAL(12,2) NULL,
  `trx` VARCHAR(40) NULL,
  `from_no` VARCHAR(30) NOT NULL DEFAULT '',
  `status` VARCHAR(10) NOT NULL DEFAULT 'new' COMMENT 'new, matched, unread, suspect, closed',
  `order_id` INT UNSIGNED NULL,
  `sms_at` DATETIME NOT NULL COMMENT 'ফোনে আসার সময়',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `trx` (`trx`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- যোগাযোগ পেজ থেকে আসা বার্তা
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `name` VARCHAR(80) NOT NULL,
  `contact` VARCHAR(120) NOT NULL,
  `body` VARCHAR(2000) NOT NULL,
  `seen` TINYINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `seen` (`seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- দোকানের কাজ: জমা রাখা কাগজ (ইউজার নিজে জমা রাখলে তবেই)
CREATE TABLE IF NOT EXISTS `docs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `doc` VARCHAR(30) NOT NULL,
  `title` VARCHAR(120) NOT NULL DEFAULT '',
  `data` MEDIUMTEXT NOT NULL COMMENT 'JSON',
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_time` (`user_id`, `updated_at`),
  CONSTRAINT `fk_docs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- কোন কাগজ কোন দিন কতবার ছাপা হয়েছে (কার কাগজ তা থাকে না)
CREATE TABLE IF NOT EXISTS `doc_uses` (
  `doc` VARCHAR(30) NOT NULL,
  `day` DATE NOT NULL,
  `n` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`doc`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- কোন টুল কোন দিন কতবার ব্যবহার হয়েছে, আর কার দিনের ফ্রি ব্যবহার কত
CREATE TABLE IF NOT EXISTS `tool_uses` (
  `tool` VARCHAR(30) NOT NULL,
  `day` DATE NOT NULL,
  `n` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`tool`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `tool_days` (
  `user_id` INT UNSIGNED NOT NULL,
  `day` DATE NOT NULL,
  `n` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `day`),
  CONSTRAINT `fk_tooldays_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- শুরুর সেটিংস
INSERT IGNORE INTO `settings` (`k`, `v`) VALUES
('site_name', 'ফটোকার্ড মেকার'),
('notice', ''),
('contact', ''),
('signup', '1'),
('signup_per_ip', '10'),
('premium_on', '1'),
('free_limit', '5'),
('free_period', 'once'),
('watermark', '1'),
('pay_bkash', ''),
('pay_nagad', ''),
('pay_rocket', ''),
('pay_help', 'নিচের যেকোনো নম্বরে টাকা পাঠিয়ে ফর্মটি পূরণ করুন। যাচাই করে প্রিমিয়াম চালু করা হবে।'),
('auto_on', '0'),
('auto_max', '2000'),
('tpl_rules', '{}'),
('docs_rule', 'login'),
('tools_rule', 'login'),
('tools_free', '10'),
('tools_off', ''),
('docs_off', '');

-- নমুনা প্যাকেজ, বন্ধ অবস্থায়; দাম ঠিক করে অ্যাডমিন থেকে চালু করুন
INSERT INTO `plans` (`name`, `price`, `days`, `cards`, `info`, `active`, `sort`)
SELECT * FROM (
  SELECT 'মাসিক' AS `name`, 199 AS `price`, 30 AS `days`, 0 AS `cards`, 'যত খুশি কার্ড' AS `info`, 0 AS `active`, 1 AS `sort`
  UNION ALL SELECT 'বার্ষিক', 1999, 365, 0, 'যত খুশি কার্ড', 0, 2
) AS `seed` WHERE NOT EXISTS (SELECT 1 FROM `plans`);

-- QR প্রিন্ট অর্ডারের ৭টি টেবিল আলাদা: database/migrations/001-qr-orders.sql
-- অ্যাডমিন > দোকান থেকে চালু করলে নিজে তৈরি হয়
