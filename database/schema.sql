-- Skema Database MySQL untuk Dokumentasi & Pengembangan XAMPP
-- Catatan: Prototipe MVP berjalan langsung menggunakan file JSON lokal (data/rooms_state.json)
-- agar siap demo tanpa setup SQL, namun skema ini siap dipakai untuk integrasi MySQL.

CREATE DATABASE IF NOT EXISTS griya_batik_homestay
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE griya_batik_homestay;

CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_code VARCHAR(16) NOT NULL UNIQUE,
  room_name VARCHAR(80) NOT NULL,
  room_type ENUM('standar', 'keluarga') NOT NULL DEFAULT 'standar',
  capacity_note VARCHAR(80) NOT NULL,
  facilities_summary TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS room_status (
  room_code VARCHAR(16) PRIMARY KEY,
  status ENUM('Tersedia', 'Terisi', 'Sedang dirapikan') NOT NULL DEFAULT 'Tersedia',
  check_in_date DATE NULL,
  nights INT NULL,
  expected_checkout_at DATETIME NULL,
  upcoming_note VARCHAR(255) NULL,
  updated_by VARCHAR(60) NOT NULL DEFAULT 'sistem',
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_room_status_room FOREIGN KEY (room_code) REFERENCES rooms(room_code)
    ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS room_status_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  room_code VARCHAR(16) NOT NULL,
  old_status VARCHAR(32) NOT NULL,
  new_status VARCHAR(32) NOT NULL,
  source VARCHAR(60) NOT NULL, -- 'google_sheets', 'auto_checkout_12', 'pengelola_ai', 'pengelola_tombol', 'reset_demo'
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS form_sync_entries (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  sheet_row_index INT NOT NULL,
  room_code VARCHAR(16) NOT NULL,
  check_in_date DATE NOT NULL,
  nights INT NOT NULL,
  special_note TEXT NULL,
  processed_at DATETIME NOT NULL,
  UNIQUE KEY uq_sheet_row (sheet_row_index, room_code, check_in_date)
);
