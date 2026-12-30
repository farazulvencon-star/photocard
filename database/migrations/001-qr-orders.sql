-- QR প্রিন্ট অর্ডার: ৭টি নতুন টেবিল। পুরোনো কোনো টেবিল বদলায় না। বারবার চালালেও ক্ষতি নেই।
-- ফিরিয়ে নিতে: 001-qr-orders-down.sql

-- দোকান (tenant): একজন মালিকের একাধিক দোকান রাখার জায়গা আছে
CREATE TABLE IF NOT EXISTS `tenants` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id` INT UNSIGNED NOT NULL,
  `kind` VARCHAR(20) NOT NULL DEFAULT 'print',
  `name` VARCHAR(80) NOT NULL,
  `code` VARCHAR(12) NOT NULL COMMENT 'QR ও ছোট লিংকের কোড',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `address` VARCHAR(160) NOT NULL DEFAULT '',
  `opts` TEXT NOT NULL COMMENT 'JSON: নিয়ম ও সেটিং',
  `open` TINYINT NOT NULL DEFAULT 0 COMMENT 'অর্ডার নিচ্ছে কি না',
  `token_day` DATE NULL,
  `token_no` INT UNSIGNED NOT NULL DEFAULT 0,
  `rev` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'কিছু বদলালে বাড়ে, পোলিং হালকা রাখতে',
  `agent_hash` CHAR(64) NULL COMMENT 'ভবিষ্যতের Windows প্রিন্ট এজেন্টের চাবি (হ্যাশ)',
  `agent_seen` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `owner_id` (`owner_id`),
  CONSTRAINT `fk_tenants_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- কে কোন দোকানে, কোন ভূমিকায়
CREATE TABLE IF NOT EXISTS `tenant_members` (
  `tenant_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'owner',
  `active` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`tenant_id`, `user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_members_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- দোকানের নিজের দাম। টাকার সব হিসাব পয়সায়
CREATE TABLE IF NOT EXISTS `shop_prices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `kind` VARCHAR(10) NOT NULL COMMENT 'print, extra',
  `paper` VARCHAR(10) NOT NULL DEFAULT '',
  `color` VARCHAR(5) NOT NULL DEFAULT '' COMMENT 'bw, color',
  `name` VARCHAR(60) NOT NULL DEFAULT '',
  `price` INT UNSIGNED NOT NULL COMMENT 'পয়সা',
  `sort` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `one` (`tenant_id`, `kind`, `paper`, `color`, `name`),
  CONSTRAINT `fk_prices_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- অর্ডার
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `kind` VARCHAR(20) NOT NULL DEFAULT 'print',
  `link` CHAR(32) NOT NULL COMMENT 'গ্রাহকের গোপন লিংক',
  `token` INT UNSIGNED NULL,
  `token_day` DATE NULL,
  `status` VARCHAR(10) NOT NULL DEFAULT 'draft' COMMENT 'draft, waiting, approved, printing, ready, done, cancelled',
  `pay` VARCHAR(10) NOT NULL DEFAULT 'unpaid' COMMENT 'unpaid, cash, bkash, nagad, due',
  `total` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'পয়সা',
  `paid` INT NOT NULL DEFAULT 0 COMMENT 'পয়সা',
  `customer` VARCHAR(60) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `note` VARCHAR(300) NOT NULL DEFAULT '',
  `pay_note` VARCHAR(60) NOT NULL DEFAULT '' COMMENT 'গ্রাহকের দেওয়া TrxID',
  `extras` TEXT NULL COMMENT 'JSON',
  `reason` VARCHAR(160) NOT NULL DEFAULT '',
  `prints` INT UNSIGNED NOT NULL DEFAULT 0,
  `agent_id` VARCHAR(40) NULL COMMENT 'ভবিষ্যতের প্রিন্ট এজেন্ট যে কাজটি নিয়েছে',
  `agent_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  `ready_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `link` (`link`),
  UNIQUE KEY `token` (`tenant_id`, `token_day`, `token`),
  KEY `queue` (`tenant_id`, `status`, `id`),
  CONSTRAINT `fk_jobs_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- অর্ডারের ফাইল। ফাইল নিজে ডিস্কে এনক্রিপ্ট করা থাকে
CREATE TABLE IF NOT EXISTS `job_files` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `ext` VARCHAR(5) NOT NULL,
  `size` INT UNSIGNED NOT NULL,
  `parts` INT UNSIGNED NOT NULL,
  `disk` CHAR(32) NOT NULL,
  `ok` TINYINT NOT NULL DEFAULT 0 COMMENT 'পুরো এসেছে ও যাচাই হয়েছে',
  `pages` INT UNSIGNED NOT NULL DEFAULT 1,
  `counted` TINYINT NOT NULL DEFAULT 0 COMMENT '১ = পাতা সার্ভার গুনেছে',
  `paper` VARCHAR(10) NOT NULL,
  `color` VARCHAR(5) NOT NULL,
  `copies` INT UNSIGNED NOT NULL DEFAULT 1,
  `page_range` VARCHAR(120) NOT NULL DEFAULT '',
  `duplex` TINYINT NOT NULL DEFAULT 0,
  `price` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'পয়সা',
  `delete_after` DATETIME NOT NULL,
  `deleted_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `sweep` (`deleted_at`, `delete_after`),
  KEY `tenant_id` (`tenant_id`),
  CONSTRAINT `fk_files_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- পাওয়া টাকা; ভুল হলে মোছা হয় না, উল্টো হিসাব বসে
CREATE TABLE IF NOT EXISTS `job_payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `amount` INT NOT NULL COMMENT 'পয়সা; ফেরত হলে ঋণাত্মক',
  `method` VARCHAR(10) NOT NULL,
  `note` VARCHAR(80) NOT NULL DEFAULT '',
  `user_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `day` (`tenant_id`, `created_at`),
  CONSTRAINT `fk_pay_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- কে কখন কী করেছে
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tenant_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NULL,
  `file_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL COMMENT 'NULL = গ্রাহক বা সিস্টেম',
  `action` VARCHAR(20) NOT NULL,
  `info` VARCHAR(200) NOT NULL DEFAULT '',
  `ip` VARCHAR(45) NOT NULL DEFAULT '',
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `job` (`job_id`, `id`),
  KEY `tenant_time` (`tenant_id`, `created_at`),
  CONSTRAINT `fk_audit_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
