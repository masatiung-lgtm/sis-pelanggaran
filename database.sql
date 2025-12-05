-- File: database.sql
-- Jalankan di phpMyAdmin

CREATE DATABASE IF NOT EXISTS db_point_pelanggaran;
USE db_point_pelanggaran;

-- Table users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'guru_bk', 'wali_kelas', 'operator') NOT NULL,
    email VARCHAR(100),
    no_hp VARCHAR(20),
    foto VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default users
INSERT INTO users (username, password, nama_lengkap, role, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Sistem', 'admin', 'admin@madrasah.sch.id'),
('guru_bk', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Guru BK', 'guru_bk', 'bk@madrasah.sch.id'),
('wali_kelas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Wali Kelas', 'wali_kelas', 'wali@madrasah.sch.id'),
('operator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Operator Sistem', 'operator', 'operator@madrasah.sch.id');

-- Table siswa
CREATE TABLE siswa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nis VARCHAR(20) UNIQUE NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    kelas VARCHAR(20),
    nama_ayah VARCHAR(100),
    nama_ibu VARCHAR(100),
    no_hp_ortu VARCHAR(20),
    foto VARCHAR(255),
    total_point INT DEFAULT 0,
    status ENUM('aktif', 'alumni', 'mutasi') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample siswa data
INSERT INTO siswa (nis, nama_lengkap, jenis_kelamin, kelas, nama_ayah, nama_ibu, no_hp_ortu, total_point) VALUES
('2023001', 'Ahmad Fauzi', 'L', 'X IPA 1', 'Budi Santoso', 'Siti Aminah', '081234567890', 15),
('2023002', 'Siti Nurhaliza', 'P', 'X IPA 1', 'Joko Widodo', 'Sri Mulyani', '081234567891', 8),
('2023003', 'Muhammad Rizki', 'L', 'X IPA 2', 'Agus Salim', 'Ratna Sari', '081234567892', 45),
('2023004', 'Dewi Lestari', 'P', 'XI IPA 1', 'Surya Dharma', 'Maya Indah', '081234567893', 62),
('2023005', 'Fajar Nugroho', 'L', 'XI IPA 1', 'Hendra Kurnia', 'Rini Wulandari', '081234567894', 28),
('2023006', 'Nadia Putri', 'P', 'XII IPA 1', 'Arif Rahman', 'Lina Marlina', '081234567895', 78),
('2023007', 'Rizky Maulana', 'L', 'XII IPA 1', 'Dedi Supriadi', 'Yuni Kartika', '081234567896', 95),
('2023008', 'Maya Sari', 'P', 'X IPA 2', 'Rudi Hartono', 'Diana Purnama', '081234567897', 12),
('2023009', 'Irfan Hakim', 'L', 'XI IPA 2', 'Ahmad Yunus', 'Sari Dewi', '081234567898', 35),
('2023010', 'Linda Wati', 'P', 'XII IPA 2', 'Bambang Sutejo', 'Ratih Permata', '081234567899', 55);

-- Table jenis_pelanggaran
CREATE TABLE jenis_pelanggaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_pelanggaran VARCHAR(200) NOT NULL,
    point INT NOT NULL,
    kategori VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample jenis pelanggaran
INSERT INTO jenis_pelanggaran (nama_pelanggaran, point, kategori) VALUES
('Terlambat datang ke sekolah', 5, 'Kedisiplinan'),
('Tidak memakai seragam lengkap', 10, 'Kedisiplinan'),
('Tidak mengerjakan PR/Tugas', 10, 'Akademik'),
('Tidak membawa buku pelajaran', 5, 'Akademik'),
('Berkata kasar/tidak sopan', 15, 'Akhlak'),
('Mengganggu teman saat belajar', 10, 'Akhlak'),
('Membawa HP ke sekolah', 20, 'Peraturan'),
('Membawa alat elektronik lain', 15, 'Peraturan'),
('Berkelahi/bermusuhan', 50, 'Pelanggaran Berat'),
('Membawa senjata tajam', 100, 'Pelanggaran Berat'),
('Menyontek saat ujian', 30, 'Akademik'),
('Meninggalkan sekolah tanpa izin', 25, 'Kedisiplinan'),
('Merokok di lingkungan sekolah', 40, 'Pelanggaran Berat'),
('Tidak mengikuti upacara', 10, 'Kedisiplinan'),
('Mengotori lingkungan sekolah', 5, 'Akhlak');

-- Table pelanggaran_siswa
CREATE TABLE pelanggaran_siswa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    jenis_pelanggaran_id INT NOT NULL,
    tanggal DATE NOT NULL,
    point INT NOT NULL,
    catatan TEXT,
    bukti_foto VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (jenis_pelanggaran_id) REFERENCES jenis_pelanggaran(id) ON DELETE CASCADE
);

-- Insert sample pelanggaran data
INSERT INTO pelanggaran_siswa (siswa_id, jenis_pelanggaran_id, tanggal, point, catatan) VALUES
(1, 1, '2024-01-15', 5, 'Terlambat 15 menit'),
(1, 5, '2024-01-20', 15, 'Berkata kasar kepada guru'),
(2, 2, '2024-01-16', 10, 'Tidak memakai dasi'),
(3, 9, '2024-01-18', 50, 'Berkelahi dengan teman'),
(4, 7, '2024-01-19', 20, 'Membawa HP dan main game'),
(5, 3, '2024-01-17', 10, 'Tidak mengerjakan PR Matematika'),
(6, 11, '2024-01-20', 30, 'Menyontek saat ulangan'),
(7, 13, '2024-01-21', 40, 'Ketahuan merokok di toilet'),
(8, 1, '2024-01-22', 5, 'Terlambat 10 menit'),
(9, 6, '2024-01-23', 10, 'Mengganggu teman saat pelajaran');

-- Update total point siswa berdasarkan data pelanggaran
UPDATE siswa s SET total_point = (
    SELECT COALESCE(SUM(point), 0) 
    FROM pelanggaran_siswa ps 
    WHERE ps.siswa_id = s.id
);