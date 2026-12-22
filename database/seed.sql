-- Data Seed Demo untuk Griya Batik Giri Sekar Homestay
-- Hanya berisi data contoh kamar dan status awal demo (tanpa data pribadi tamu).

USE griya_batik_homestay;

INSERT INTO rooms (room_code, room_name, room_type, capacity_note, facilities_summary, is_active) VALUES
('01', 'Kamar 01', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('02', 'Kamar 02', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('03', 'Kamar 03', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('04', 'Kamar 04', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('05', 'Kamar 05', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('06', 'Kamar 06', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('07', 'Kamar 07', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('08', 'Kamar 08', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('09', 'Kamar 09', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('10', 'Kamar 10', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('11', 'Kamar 11', 'standar', '1-2 orang', 'Kipas angin, toilet, tempat tidur sederhana (Rp 150.000/malam)', 1),
('KEL-01', 'Kamar Keluarga 01', 'keluarga', '4 orang', '3 tempat tidur, AC, TV, dapur, kamar mandi sharing (Rp 450.000/malam)', 1),
('KEL-02', 'Kamar Keluarga 02', 'keluarga', '4 orang', '3 tempat tidur, AC, TV, dapur, kamar mandi sharing (Rp 450.000/malam)', 1)
ON DUPLICATE KEY UPDATE
  room_name = VALUES(room_name),
  room_type = VALUES(room_type),
  capacity_note = VALUES(capacity_note),
  facilities_summary = VALUES(facilities_summary);

INSERT INTO room_status (room_code, status, check_in_date, nights, expected_checkout_at, upcoming_note, updated_by, updated_at) VALUES
('01', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('02', 'Terisi', CURDATE(), 2, CONCAT(DATE_ADD(CURDATE(), INTERVAL 2 DAY), ' 12:00:00'), 'Contoh data demo: tamu tiba malam', 'demo_seed', NOW()),
('03', 'Sedang dirapikan', NULL, NULL, NULL, NULL, 'auto_checkout_12', NOW()),
('04', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('05', 'Terisi', CURDATE(), 1, CONCAT(DATE_ADD(CURDATE(), INTERVAL 1 DAY), ' 12:00:00'), NULL, 'demo_seed', NOW()),
('06', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('07', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('08', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('09', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('10', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('11', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('KEL-01', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW()),
('KEL-02', 'Tersedia', NULL, NULL, NULL, NULL, 'sistem', NOW())
ON DUPLICATE KEY UPDATE
  status = VALUES(status),
  updated_at = NOW();

INSERT INTO room_status_log (room_code, old_status, new_status, source, note, created_at) VALUES
('03', 'Terisi', 'Sedang dirapikan', 'auto_checkout_12', 'Contoh log demo: otomatis melewati pukul 12.00 WIB', NOW()),
('02', 'Tersedia', 'Terisi', 'reset_demo', 'Contoh log demo awal', NOW());
