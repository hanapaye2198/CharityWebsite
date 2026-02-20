-- Production Database Setup for Matthews Home Foundation
-- Database: u865638873_donation

-- Create donations table if it doesn't exist
CREATE TABLE IF NOT EXISTS `donations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `donor_name` varchar(120) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `frequency` enum('one-time','monthly') DEFAULT 'one-time',
  `donation_type` varchar(100) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `merchantTransId` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `merchantTransId` (`merchantTransId`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SurePay webhook: payments table (merchant_trans_id = merchantTransId from SurePay)
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `merchant_trans_id` VARCHAR(255) UNIQUE,
  `acquirement_id` VARCHAR(255),
  `transaction_id` VARCHAR(255),
  `amount` DECIMAL(12,2),
  `status` ENUM('pending','paid','failed') DEFAULT 'pending',
  `raw_payload` JSON,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create webhook_logs table for Maya webhook auditing
CREATE TABLE IF NOT EXISTS `webhook_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_type` VARCHAR(100),
  `reference_number` VARCHAR(255),
  `payload` LONGTEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify table structure
DESCRIBE donations;
DESCRIBE webhook_logs;

