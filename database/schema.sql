CREATE TABLE `organizations` (
  `pkey` int unsigned NOT NULL AUTO_INCREMENT,
  `organization_name` varchar(255) NOT NULL,
  `contact_fname` varchar(100) DEFAULT NULL,
  `contact_lname` varchar(100) DEFAULT NULL,
  `contact_email` varchar(50) DEFAULT NULL,
  `contact_phone` varchar(50) DEFAULT NULL,
  `contact_title` varchar(50) DEFAULT NULL,
  `address` text,
  `city` varchar(100) DEFAULT NULL,
  `state` char(2) DEFAULT NULL,
  `zip` varchar(15) DEFAULT NULL,
  `fax` varchar(50) DEFAULT NULL,
  `njein` varchar(12) DEFAULT NULL,
  `siccode` varchar(8) DEFAULT NULL,
  `naics` varchar(8) DEFAULT NULL,
  `exposed_employees` int unsigned DEFAULT NULL,
  `average_employees` int unsigned DEFAULT NULL,
  `county_code` varchar(6) DEFAULT NULL,
  `emergency_phone` varchar(50) DEFAULT NULL,
  `rtk_type` enum('Public','Private') NOT NULL,
  `facility_count` int unsigned DEFAULT NULL,
  `operations` varchar(255) DEFAULT NULL,
  `comments` text,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pkey`),
  UNIQUE KEY `organizations_organization_name_unique` (`organization_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `roles` (
  `pkey` int unsigned NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `permissions` json NOT NULL,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`pkey`),
  UNIQUE KEY `roles_role_name_unique` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `users` (
  `pid` char(10) NOT NULL,
  `role` int unsigned NOT NULL,
  `netid` varchar(25) NOT NULL,
  `email` varchar(244) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `fname` varchar(100) DEFAULT NULL,
  `lname` varchar(100) DEFAULT NULL,
  `comments` text,
  `organization` int unsigned NOT NULL,
  `client_directory` varchar(25) DEFAULT 'default',
  `api_token` char(32) DEFAULT NULL,
  `masquerade_token` char(32) DEFAULT NULL,
  `new_tab_token` char(32) DEFAULT NULL,
  `contact_us` varchar(255) DEFAULT NULL,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`netid`),
  UNIQUE KEY `users_pid_unique` (`pid`),
  KEY `users_role_foreign` (`role`),
  KEY `users_organization_foreign` (`organization`),
  CONSTRAINT `users_organization_foreign` FOREIGN KEY (`organization`) REFERENCES `organizations` (`pkey`),
  CONSTRAINT `users_role_foreign` FOREIGN KEY (`role`) REFERENCES `roles` (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `permissions` (
  `pkey` int unsigned NOT NULL,
  `short_description` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `location` varchar(7) DEFAULT NULL,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;