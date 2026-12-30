-- =============================================================================
-- Omah Laundry — Migrasi ALTER TABLE untuk Fitur Pembayaran & Pengambilan
-- Pilih database `omahlaundry` dulu di phpMyAdmin, lalu import / jalankan file ini.
-- Aman untuk data lama: tidak menghapus atau mengubah kolom dan data existing.
-- Compatible with MySQL 5.7+ / 8.0+ and MariaDB 10.4+ (XAMPP)
-- =============================================================================

ALTER TABLE `orders`
  ADD COLUMN `pickup_method` ENUM('ambil_sendiri', 'diantar') NOT NULL DEFAULT 'ambil_sendiri' AFTER `total_cost`,
  ADD COLUMN `delivery_distance_km` DECIMAL(6, 2) NOT NULL DEFAULT 0.00 AFTER `pickup_method`,
  ADD COLUMN `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `delivery_distance_km`,
  ADD COLUMN `payment_method` ENUM('tunai', 'qris') NOT NULL DEFAULT 'tunai' AFTER `shipping_fee`,
  ADD COLUMN `payment_status` ENUM('belum_dibayar', 'lunas') NOT NULL DEFAULT 'belum_dibayar' AFTER `payment_method`,
  ADD COLUMN `paid_at` DATETIME NULL DEFAULT NULL AFTER `payment_status`;
