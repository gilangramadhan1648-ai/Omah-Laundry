-- =============================================================================
-- Omah Laundry — MySQL Database Schema & Initial Seed Data
-- Compatible with MySQL 5.7+ / 8.0+ and MariaDB 10.4+ (XAMPP)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `omah_laundry`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `omah_laundry`;

-- -----------------------------------------------------------------------------
-- Table: users (Admin & Karyawan accounts)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `username` VARCHAR(80) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'karyawan') NOT NULL DEFAULT 'karyawan',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: customers
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(40) NOT NULL,
  `address` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: orders
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(32) NOT NULL,
  `customer_id` INT UNSIGNED NOT NULL,
  `service` ENUM('Reguler', 'Kilat', 'Satuan', 'Treatment') NOT NULL,
  `quantity` DECIMAL(10, 2) NOT NULL,
  `unit` ENUM('kg', 'pcs') NOT NULL,
  `price_per_unit` INT UNSIGNED NOT NULL,
  `total_cost` INT UNSIGNED NOT NULL,
  `pickup_method` ENUM('ambil_sendiri', 'diantar') NOT NULL DEFAULT 'ambil_sendiri',
  `delivery_distance_km` DECIMAL(6, 2) NOT NULL DEFAULT 0.00,
  `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0,
  `payment_method` ENUM('tunai', 'qris') NOT NULL DEFAULT 'tunai',
  `payment_status` ENUM('belum_dibayar', 'lunas') NOT NULL DEFAULT 'belum_dibayar',
  `paid_at` DATETIME NULL DEFAULT NULL,
  `status_stage` ENUM('diterima', 'dicuci', 'dikeringkan', 'disetrika', 'dikemas', 'siap', 'selesai') NOT NULL DEFAULT 'diterima',
  `received_date` DATE NOT NULL,
  `estimated_date` DATE NOT NULL,
  `notes` TEXT NOT NULL,
  `issue_note` TEXT NOT NULL,
  `issue_updated_at` DATETIME NULL DEFAULT NULL,
  `stage_history_json` LONGTEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_order_code` (`order_code`),
  KEY `idx_orders_customer_id` (`customer_id`),
  KEY `idx_orders_status_stage` (`status_stage`),
  KEY `idx_orders_received_date` (`received_date`),
  CONSTRAINT `fk_orders_customer`
    FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Table: settings (Key-value outlet settings)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Initial Seed Data
-- =============================================================================

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('business_name', 'Omah Laundry'),
  ('whatsapp_number', '6283856081527'),
  ('business_address', '[Alamat lengkap outlet — Sukoharjo, Jawa Tengah]'),
  ('business_hours', '[Jam buka outlet — contoh: Setiap hari, 07.00–21.00 WIB]');

-- Seed sample customers & orders only when customers table is empty
INSERT INTO `customers` (`id`, `name`, `phone`, `address`, `created_at`)
SELECT * FROM (
  SELECT 1 AS id, 'Anisa Rahmawati' AS name, '081345670101' AS phone, 'Jl. Jend. Sudirman No. 14, Sukoharjo' AS address, '2026-12-04 08:00:00' AS created_at
  UNION ALL SELECT 2, 'Bagas Prasetyo', '085788990202', 'Perum Solo Baru Sektor 2, Sukoharjo', '2026-12-04 08:00:00'
  UNION ALL SELECT 3, 'Citra Kusuma', '082133440303', 'Area Kos Grogol, Sukoharjo', '2026-12-04 08:00:00'
  UNION ALL SELECT 4, 'Danang Wijaya', '087811220404', 'Jl. Slamet Riyadi No. 31, Kartasura, Sukoharjo', '2026-12-04 08:00:00'
  UNION ALL SELECT 5, 'Eka Nurhayati', '081955660505', 'Jl. Veteran No. 19, Sukoharjo', '2026-12-04 08:00:00'
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `customers` LIMIT 1);

INSERT INTO `orders` (
  `order_code`, `customer_id`, `service`, `quantity`, `unit`, `price_per_unit`,
  `total_cost`, `pickup_method`, `delivery_distance_km`, `shipping_fee`,
  `payment_method`, `payment_status`, `paid_at`,
  `status_stage`, `received_date`, `estimated_date`, `notes`,
  `issue_note`, `issue_updated_at`, `stage_history_json`, `created_at`, `updated_at`
)
SELECT * FROM (
  SELECT
    'OMH-202612-101' AS order_code,
    1 AS customer_id,
    'Reguler' AS service,
    4.00 AS quantity,
    'kg' AS unit,
    12000 AS price_per_unit,
    48000 AS total_cost,
    'ambil_sendiri' AS pickup_method,
    0.00 AS delivery_distance_km,
    0 AS shipping_fee,
    'tunai' AS payment_method,
    'belum_dibayar' AS payment_status,
    NULL AS paid_at,
    'dikeringkan' AS status_stage,
    '2026-12-07' AS received_date,
    '2026-12-09' AS estimated_date,
    'Pisahkan kemeja putih dan bahan katun' AS notes,
    '' AS issue_note,
    NULL AS issue_updated_at,
    '[{"stage":"diterima","timestamp":"2026-12-07T08:30:00.000Z"},{"stage":"dicuci","timestamp":"2026-12-07T10:15:00.000Z"},{"stage":"dikeringkan","timestamp":"2026-12-08T09:00:00.000Z"}]' AS stage_history_json,
    '2026-12-07 08:30:00' AS created_at,
    '2026-12-08 09:00:00' AS updated_at
  UNION ALL SELECT
    'OMH-202612-102', 2, 'Kilat', 3.00, 'kg', 20000, 60000,
    'diantar', 6.50, 4000, 'qris', 'belum_dibayar', NULL, 'disetrika',
    '2026-12-08', '2026-12-09', 'Mohon dilipat rapi untuk perjalanan dinas', '', NULL,
    '[{"stage":"diterima","timestamp":"2026-12-08T07:45:00.000Z"},{"stage":"dicuci","timestamp":"2026-12-08T08:30:00.000Z"},{"stage":"dikeringkan","timestamp":"2026-12-08T10:00:00.000Z"},{"stage":"disetrika","timestamp":"2026-12-08T11:20:00.000Z"}]',
    '2026-12-08 07:45:00', '2026-12-08 11:20:00'
  UNION ALL SELECT
    'OMH-202612-103', 3, 'Treatment', 2.00, 'pcs', 35000, 70000,
    'ambil_sendiri', 0.00, 0, 'tunai', 'belum_dibayar', NULL, 'dikeringkan',
    '2026-12-06', '2026-12-10', 'Noda kopi di bagian lengan jaket krem',
    'Proses pengeringan alami membutuhkan waktu tambahan karena hujan deras.', '2026-12-08 08:00:00',
    '[{"stage":"diterima","timestamp":"2026-12-06T10:00:00.000Z"},{"stage":"dicuci","timestamp":"2026-12-06T13:00:00.000Z"},{"stage":"dikeringkan","timestamp":"2026-12-07T09:30:00.000Z"}]',
    '2026-12-06 10:00:00', '2026-12-07 09:30:00'
  UNION ALL SELECT
    'OMH-202612-104', 4, 'Satuan', 2.00, 'pcs', 15000, 30000,
    'diantar', 3.00, 0, 'qris', 'lunas', '2026-12-07 14:10:00', 'siap',
    '2026-12-06', '2026-12-08', 'Jas kerja hitam + celana bahan', '', NULL,
    '[{"stage":"diterima","timestamp":"2026-12-06T09:00:00.000Z"},{"stage":"dicuci","timestamp":"2026-12-06T11:00:00.000Z"},{"stage":"dikeringkan","timestamp":"2026-12-06T15:00:00.000Z"},{"stage":"disetrika","timestamp":"2026-12-07T10:00:00.000Z"},{"stage":"dikemas","timestamp":"2026-12-07T14:00:00.000Z"},{"stage":"siap","timestamp":"2026-12-08T08:00:00.000Z"}]',
    '2026-12-06 09:00:00', '2026-12-08 08:00:00'
  UNION ALL SELECT
    'OMH-202612-105', 5, 'Reguler', 5.50, 'kg', 12000, 66000,
    'ambil_sendiri', 0.00, 0, 'tunai', 'lunas', '2026-12-06 10:15:00', 'selesai',
    '2026-12-04', '2026-12-06', 'Parfum aroma lavender', '', NULL,
    '[{"stage":"diterima","timestamp":"2026-12-04T09:15:00.000Z"},{"stage":"dicuci","timestamp":"2026-12-04T11:00:00.000Z"},{"stage":"dikeringkan","timestamp":"2026-12-04T15:30:00.000Z"},{"stage":"disetrika","timestamp":"2026-12-05T09:30:00.000Z"},{"stage":"dikemas","timestamp":"2026-12-05T13:00:00.000Z"},{"stage":"siap","timestamp":"2026-12-05T15:00:00.000Z"},{"stage":"selesai","timestamp":"2026-12-06T10:20:00.000Z"}]',
    '2026-12-04 09:15:00', '2026-12-06 10:20:00'
) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM `orders` LIMIT 1);
