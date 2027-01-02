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
  `deleted_at` timestamp NULL DEFAULT NULL,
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
  `card_header` varchar(50) DEFAULT NULL,
  `sub_card_header` varchar(50) DEFAULT NULL,
  `checkbox_label` varchar(50) DEFAULT NULL,
  `location` varchar(7) DEFAULT NULL,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `buildings` (
  `pkey` int unsigned NOT NULL AUTO_INCREMENT,
  `organization` int unsigned NOT NULL,
  `building_name` varchar(255) NOT NULL,
  `contact_fname` varchar(100) DEFAULT NULL,
  `contact_lname` varchar(100) DEFAULT NULL,
  `contact_email` varchar(50) DEFAULT NULL,
  `contact_phone` varchar(50) DEFAULT NULL,
  `contact_title` varchar(50) DEFAULT NULL,
  `address` text,
  `city` varchar(100) DEFAULT NULL,
  `state` char(2) DEFAULT NULL,
  `zip` varchar(15) DEFAULT NULL,
  `fax` varchar(15) DEFAULT NULL,
  `njein` varchar(12) DEFAULT NULL,
  `siccode` varchar(8) DEFAULT NULL,
  `naics` varchar(8) DEFAULT NULL,
  `exposed_employees` int unsigned DEFAULT NULL,
  `average_employees` int unsigned DEFAULT NULL,
  `facility_id` varchar(30) DEFAULT NULL,
  `county_code` varchar(6) DEFAULT NULL,
  `emergency_phone` varchar(50) DEFAULT NULL,
  `operations` text,
  `comments` text 
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `original_pkey` int DEFAULT NULL,
  PRIMARY KEY (`pkey`),
  UNIQUE KEY `buildings_organization_building_name_unique` (`organization`,`building_name`),
  CONSTRAINT `buildings_organization_foreign` FOREIGN KEY (`organization`) REFERENCES `organizations` (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rooms` (
  `pkey` int unsigned NOT NULL AUTO_INCREMENT,
  `building` int unsigned NOT NULL,
  `room_name` varchar(255)  NOT NULL,
  `room_comments` text,
  `updated_by` varchar(25), NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `original_pkey` int DEFAULT NULL,
  PRIMARY KEY (`pkey`),
  UNIQUE KEY `rooms_building_room_name_unique` (`building`,`room_name`),
  KEY `original_pkey` (`original_pkey`),
  CONSTRAINT `rooms_building_foreign` FOREIGN KEY (`building`) REFERENCES `buildings` (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `settings` (
  `pkey` int unsigned NOT NULL,
  `contact_name` varchar(75) DEFAULT NULL,
  `contact_phone` varchar(50) DEFAULT NULL,
  `contact_email` varchar(75) DEFAULT NULL,
  `doh_start_date` date DEFAULT NULL,
  `doh_end_date` date DEFAULT NULL,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `state_rtk_user` varchar(15) DEFAULT NULL,
  `state_rtk_password` varchar(50) DEFAULT NULL,
  `state_rtk_year` mediumint DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `links` (
  `pkey` int unsigned NOT NULL,
  `html_link` varchar(255) DEFAULT NULL,
  `link_text` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `manufacturers` (
  `pkey` int unsigned NOT NULL AUTO_INCREMENT,
  `manufacturer_name` varchar(255) NOT NULL,
  `address` text,
  `updated_by` varchar(25) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pkey`),
  UNIQUE KEY `manufacturers_manufacturer_name_unique` (`manufacturer_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rtk_chemicals` (
  `substance` char(4) DEFAULT NULL,
  `chemical` varchar(255) DEFAULT NULL,
  `cas` varchar(25) DEFAULT NULL,
  `dot` char(4) DEFAULT NULL,
  `health_codes` varchar(50) DEFAULT NULL,
  `full_health_codes` varchar(50) DEFAULT NULL,
  `source` varchar(50) DEFAULT NULL,
  `threshold` mediumint DEFAULT NULL,
  KEY `cas` (`cas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rtk_container_codes` (
  `pkey` char(2) NOT NULL,
  `container` varchar(50) NOT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rtk_inventory_codes` (
  `pkey` char(2) NOT NULL,
  `inventory_range` varchar(25) NOT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rtk_mixture_codes` (
  `pkey` char(2) NOT NULL,
  `mixture` varchar(50) NOT NULL,
  `labels_order` tinyint DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rtk_storage_codes` (
  `pkey` char(2) NOT NULL,
  `storage` varchar(75) NOT NULL,
  `storage_type` char(1) NOT NULL,
  `shortname` varchar(50) NOT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `products` (
  `pkey` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_name` VARCHAR(255) NOT NULL,
  `no_msds` TINYINT UNSIGNED NOT NULL,
  `non_hazardous` ENUM('Y','N')  NOT NULL DEFAULT 'N',
  `manufacturer` INT UNSIGNED NOT NULL,
  `msds` VARCHAR(255) DEFAULT '',
  `msds_update_year` MEDIUMINT UNSIGNED DEFAULT NULL,
  `use_code` INT UNSIGNED NOT NULL,
  `sds` VARCHAR(255)  DEFAULT '',
  `msds_found` CHAR(1) DEFAULT 'N',
  `sds_found` CHAR(1) DEFAULT 'N',
  `sds_searched` TIMESTAMP NULL DEFAULT NULL,
  `msds_searched` TIMESTAMP NULL DEFAULT NULL,
  `updated_by` VARCHAR(25) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`pkey`),
  KEY `manufacturer` (`manufacturer`),
  KEY `use_code` (`use_code`),
  KEY `no_msds` (`no_msds`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`manufacturer`) REFERENCES `manufacturers` (`pkey`),
  CONSTRAINT `products_ibfk_2` FOREIGN KEY (`use_code`) REFERENCES `rtk_uses` (`pkey`),
  CONSTRAINT `products_ibfk_3` FOREIGN KEY (`no_msds`) REFERENCES `no_msds` (`pkey`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `no_msds` (
  `pkey` TINYINT UNSIGNED NOT NULL,
  `reason` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=INNODB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `rtk_uses` (
  `pkey` int unsigned NOT NULL AUTO_INCREMENT,
  `use_text` varchar(75) NOT NULL,
  `state_text` varchar(75)  DEFAULT NULL,
  PRIMARY KEY (`pkey`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;