-- ============================================================
-- DATABASE: PMB (Penerimaan Mahasiswa Baru)
-- University Admissions & Enrollment System
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pmb_universitas` 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `pmb_universitas`;

-- ------------------------------------------------------------
-- TABLE: admin
-- ------------------------------------------------------------
CREATE TABLE `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `role` ENUM('superadmin','admin','reviewer') NOT NULL DEFAULT 'admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `admin` (`nama`, `username`, `password`, `email`, `role`) VALUES
('Super Admin', 'superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin@universitas.ac.id', 'superadmin'),
('Admin PMB', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@universitas.ac.id', 'admin');
-- Default password: "password"

-- ------------------------------------------------------------
-- TABLE: program_studi
-- ------------------------------------------------------------
CREATE TABLE `program_studi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_prodi` VARCHAR(10) NOT NULL UNIQUE,
  `nama_prodi` VARCHAR(100) NOT NULL,
  `fakultas` VARCHAR(100) NOT NULL,
  `jenjang` ENUM('D3','S1','S2','S3') NOT NULL DEFAULT 'S1',
  `kuota` INT NOT NULL DEFAULT 50,
  `biaya_pendaftaran` DECIMAL(12,2) NOT NULL DEFAULT 250000.00,
  `ukt_min` DECIMAL(12,2) NOT NULL DEFAULT 3000000.00,
  `ukt_max` DECIMAL(12,2) NOT NULL DEFAULT 8000000.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `program_studi` (`kode_prodi`, `nama_prodi`, `fakultas`, `jenjang`, `kuota`, `biaya_pendaftaran`, `ukt_min`, `ukt_max`) VALUES
('TI01', 'Teknik Informatika', 'Fakultas Teknik', 'S1', 80, 250000, 3500000, 8000000),
('SI01', 'Sistem Informasi', 'Fakultas Teknik', 'S1', 60, 250000, 3000000, 7500000),
('MN01', 'Manajemen', 'Fakultas Ekonomi & Bisnis', 'S1', 100, 250000, 2500000, 7000000),
('AK01', 'Akuntansi', 'Fakultas Ekonomi & Bisnis', 'S1', 80, 250000, 2500000, 7000000),
('HK01', 'Hukum', 'Fakultas Hukum', 'S1', 60, 250000, 2500000, 6500000),
('PD01', 'Pendidikan Matematika', 'Fakultas Keguruan', 'S1', 50, 250000, 2000000, 5500000),
('FK01', 'Farmasi', 'Fakultas Kesehatan', 'S1', 40, 300000, 4000000, 9000000),
('PS01', 'Psikologi', 'Fakultas Psikologi', 'S1', 50, 250000, 3000000, 7000000);

-- ------------------------------------------------------------
-- TABLE: tahun_akademik
-- ------------------------------------------------------------
CREATE TABLE `tahun_akademik` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tahun` VARCHAR(9) NOT NULL COMMENT 'e.g. 2025/2026',
  `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
  `tgl_buka_pendaftaran` DATE NOT NULL,
  `tgl_tutup_pendaftaran` DATE NOT NULL,
  `tgl_pengumuman` DATE NOT NULL,
  `tgl_daftar_ulang_mulai` DATE NOT NULL,
  `tgl_daftar_ulang_akhir` DATE NOT NULL,
  `tgl_ospek` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `tahun_akademik` (`tahun`, `semester`, `tgl_buka_pendaftaran`, `tgl_tutup_pendaftaran`, `tgl_pengumuman`, `tgl_daftar_ulang_mulai`, `tgl_daftar_ulang_akhir`, `tgl_ospek`, `is_active`) VALUES
('2025/2026', 'Ganjil', '2025-05-01', '2025-07-31', '2025-08-15', '2025-08-16', '2025-08-30', '2025-09-08', 1);

-- ------------------------------------------------------------
-- TABLE: pendaftar (Applicants - Step 1: Online Registration)
-- ------------------------------------------------------------
CREATE TABLE `pendaftar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `no_pendaftaran` VARCHAR(20) NOT NULL UNIQUE,
  `tahun_akademik_id` INT NOT NULL,
  `prodi_id` INT NOT NULL,
  
  -- Data Pribadi
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `nik` VARCHAR(16) NOT NULL UNIQUE,
  `tempat_lahir` VARCHAR(100) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `jenis_kelamin` ENUM('L','P') NOT NULL,
  `agama` ENUM('Islam','Kristen','Katolik','Hindu','Buddha','Konghucu') NOT NULL,
  `kewarganegaraan` VARCHAR(50) NOT NULL DEFAULT 'Indonesia',
  `golongan_darah` ENUM('A','B','AB','O','Tidak Tahu') DEFAULT 'Tidak Tahu',
  
  -- Alamat
  `alamat` TEXT NOT NULL,
  `kelurahan` VARCHAR(100) NOT NULL,
  `kecamatan` VARCHAR(100) NOT NULL,
  `kota` VARCHAR(100) NOT NULL,
  `provinsi` VARCHAR(100) NOT NULL,
  `kode_pos` VARCHAR(10) NOT NULL,
  
  -- Kontak
  `no_hp` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  
  -- Data Orang Tua
  `nama_ayah` VARCHAR(100) NOT NULL,
  `pekerjaan_ayah` VARCHAR(100) NOT NULL,
  `nama_ibu` VARCHAR(100) NOT NULL,
  `pekerjaan_ibu` VARCHAR(100) NOT NULL,
  `no_hp_ortu` VARCHAR(20) NOT NULL,
  `penghasilan_ortu` ENUM('< 1 Juta','1-3 Juta','3-5 Juta','5-10 Juta','> 10 Juta') NOT NULL,
  
  -- Data Pendidikan
  `asal_sekolah` VARCHAR(150) NOT NULL,
  `jurusan_sekolah` VARCHAR(100) NOT NULL,
  `tahun_lulus` YEAR NOT NULL,
  `no_ijazah` VARCHAR(50),
  `nilai_rata_rata` DECIMAL(5,2),
  
  -- Status
  `status` ENUM('draft','submitted','dokumen_review','diterima','ditolak','daftar_ulang','lunas','ospek') NOT NULL DEFAULT 'draft',
  `gelombang` TINYINT NOT NULL DEFAULT 1,
  
  -- Timestamps
  `tgl_daftar` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `tgl_submit` TIMESTAMP NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`tahun_akademik_id`) REFERENCES `tahun_akademik`(`id`),
  FOREIGN KEY (`prodi_id`) REFERENCES `program_studi`(`id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: dokumen_pendaftar (Step 2: Document Upload)
-- ------------------------------------------------------------
CREATE TABLE `dokumen_pendaftar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pendaftar_id` INT NOT NULL,
  `jenis_dokumen` ENUM(
    'foto',
    'ktp',
    'ijazah',
    'transkrip_nilai',
    'kartu_keluarga',
    'surat_keterangan_lulus',
    'prestasi',
    'sertifikat_lainnya'
  ) NOT NULL,
  `nama_file` VARCHAR(255) NOT NULL,
  `path_file` VARCHAR(500) NOT NULL,
  `ukuran_file` INT NOT NULL COMMENT 'in bytes',
  `mime_type` VARCHAR(100) NOT NULL,
  `status_verifikasi` ENUM('menunggu','valid','tidak_valid') NOT NULL DEFAULT 'menunggu',
  `catatan` TEXT,
  `diverifikasi_oleh` INT NULL,
  `tgl_upload` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `tgl_verifikasi` TIMESTAMP NULL,
  
  FOREIGN KEY (`pendaftar_id`) REFERENCES `pendaftar`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `admin`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: seleksi_berkas (Step 2: Document Review by Admin)
-- ------------------------------------------------------------
CREATE TABLE `seleksi_berkas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pendaftar_id` INT NOT NULL UNIQUE,
  `admin_id` INT NOT NULL,
  `status` ENUM('lulus','tidak_lulus','perlu_perbaikan') NOT NULL,
  `nilai_akademik` DECIMAL(5,2) DEFAULT NULL COMMENT 'Nilai dari rapor/ijazah',
  `skor_seleksi` DECIMAL(5,2) DEFAULT NULL COMMENT 'Skor total seleksi berkas',
  `catatan` TEXT,
  `tgl_seleksi` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`pendaftar_id`) REFERENCES `pendaftar`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_id`) REFERENCES `admin`(`id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: pengumuman_hasil (Step 3: Results Announcement)
-- ------------------------------------------------------------
CREATE TABLE `pengumuman_hasil` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pendaftar_id` INT NOT NULL UNIQUE,
  `tahun_akademik_id` INT NOT NULL,
  `prodi_id` INT NOT NULL,
  `status_kelulusan` ENUM('diterima','ditolak','cadangan') NOT NULL,
  `nomor_registrasi` VARCHAR(20) NULL UNIQUE COMMENT 'NIM calon jika diterima',
  `catatan_resmi` TEXT,
  `tgl_pengumuman` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `sudah_dibaca` TINYINT(1) DEFAULT 0,
  `tgl_dibaca` TIMESTAMP NULL,
  
  FOREIGN KEY (`pendaftar_id`) REFERENCES `pendaftar`(`id`),
  FOREIGN KEY (`tahun_akademik_id`) REFERENCES `tahun_akademik`(`id`),
  FOREIGN KEY (`prodi_id`) REFERENCES `program_studi`(`id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: daftar_ulang (Step 4: Re-enrollment & Payment)
-- ------------------------------------------------------------
CREATE TABLE `daftar_ulang` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pendaftar_id` INT NOT NULL UNIQUE,
  `no_transaksi` VARCHAR(30) NOT NULL UNIQUE,
  `nominal_ukt` DECIMAL(12,2) NOT NULL,
  `nominal_biaya_lain` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `total_bayar` DECIMAL(12,2) NOT NULL,
  `metode_bayar` ENUM('transfer_bank','virtual_account','tunai','kartu_kredit') NOT NULL,
  `bank` VARCHAR(50) NULL,
  `no_rekening_tujuan` VARCHAR(30) NULL,
  `bukti_bayar` VARCHAR(500) NULL COMMENT 'path file bukti transfer',
  `status_bayar` ENUM('menunggu','verifikasi','lunas','gagal') NOT NULL DEFAULT 'menunggu',
  `tgl_bayar` TIMESTAMP NULL,
  `diverifikasi_oleh` INT NULL,
  `tgl_verifikasi` TIMESTAMP NULL,
  `catatan` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`pendaftar_id`) REFERENCES `pendaftar`(`id`),
  FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `admin`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: peserta_ospek (Step 5: OSPEK)
-- ------------------------------------------------------------
CREATE TABLE `peserta_ospek` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pendaftar_id` INT NOT NULL UNIQUE,
  `nim` VARCHAR(20) NOT NULL UNIQUE,
  `kelompok_ospek` VARCHAR(10) NULL,
  `nama_kelompok` VARCHAR(50) NULL,
  `pembimbing` VARCHAR(100) NULL,
  `status_kehadiran` ENUM('terdaftar','hadir','tidak_hadir','sakit') NOT NULL DEFAULT 'terdaftar',
  `nilai_ospek` DECIMAL(5,2) NULL,
  `keterangan` TEXT,
  `tgl_registrasi_ospek` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`pendaftar_id`) REFERENCES `pendaftar`(`id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: notifikasi
-- ------------------------------------------------------------
CREATE TABLE `notifikasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pendaftar_id` INT NOT NULL,
  `judul` VARCHAR(200) NOT NULL,
  `pesan` TEXT NOT NULL,
  `tipe` ENUM('info','sukses','peringatan','error') NOT NULL DEFAULT 'info',
  `sudah_dibaca` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`pendaftar_id`) REFERENCES `pendaftar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- TABLE: pengumuman_umum (General Announcements)
-- ------------------------------------------------------------
CREATE TABLE `pengumuman_umum` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(200) NOT NULL,
  `konten` TEXT NOT NULL,
  `tipe` ENUM('info','penting','jadwal','lainnya') NOT NULL DEFAULT 'info',
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `admin_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  FOREIGN KEY (`admin_id`) REFERENCES `admin`(`id`)
) ENGINE=InnoDB;

INSERT INTO `pengumuman_umum` (`judul`, `konten`, `tipe`, `is_published`, `admin_id`) VALUES
('Pendaftaran Mahasiswa Baru 2025/2026 Dibuka!', 'Pendaftaran mahasiswa baru tahun akademik 2025/2026 telah dibuka. Silakan daftarkan diri Anda melalui sistem online ini. Pendaftaran dibuka hingga 31 Juli 2025.', 'penting', 1, 1),
('Persyaratan Dokumen Pendaftaran', 'Dokumen yang diperlukan: (1) Fotokopi KTP/Kartu Keluarga, (2) Ijazah atau Surat Keterangan Lulus, (3) Transkrip Nilai/SKHU, (4) Pas foto 3x4 background merah, (5) Sertifikat prestasi (jika ada).', 'info', 1, 1),
('Jadwal Lengkap PMB 2025/2026', 'Pendaftaran Online: 1 Mei - 31 Juli 2025 | Seleksi Berkas: 1-14 Agustus 2025 | Pengumuman: 15 Agustus 2025 | Daftar Ulang: 16-30 Agustus 2025 | OSPEK: 8 September 2025.', 'jadwal', 1, 1);

-- ------------------------------------------------------------
-- VIEWS untuk kemudahan query
-- ------------------------------------------------------------

CREATE OR REPLACE VIEW `v_pendaftar_lengkap` AS
SELECT 
  p.id,
  p.no_pendaftaran,
  p.nama_lengkap,
  p.email,
  p.no_hp,
  p.jenis_kelamin,
  p.status,
  p.gelombang,
  p.tgl_daftar,
  ps.nama_prodi,
  ps.fakultas,
  ps.jenjang,
  ta.tahun AS tahun_akademik,
  ta.semester,
  ph.status_kelulusan,
  ph.nomor_registrasi,
  dr.status_bayar,
  dr.total_bayar
FROM `pendaftar` p
LEFT JOIN `program_studi` ps ON p.prodi_id = ps.id
LEFT JOIN `tahun_akademik` ta ON p.tahun_akademik_id = ta.id
LEFT JOIN `pengumuman_hasil` ph ON p.id = ph.pendaftar_id
LEFT JOIN `daftar_ulang` dr ON p.id = dr.pendaftar_id;

CREATE OR REPLACE VIEW `v_statistik_pmb` AS
SELECT
  ta.tahun AS tahun_akademik,
  COUNT(p.id) AS total_pendaftar,
  SUM(CASE WHEN p.status = 'submitted' THEN 1 ELSE 0 END) AS menunggu_review,
  SUM(CASE WHEN ph.status_kelulusan = 'diterima' THEN 1 ELSE 0 END) AS diterima,
  SUM(CASE WHEN ph.status_kelulusan = 'ditolak' THEN 1 ELSE 0 END) AS ditolak,
  SUM(CASE WHEN dr.status_bayar = 'lunas' THEN 1 ELSE 0 END) AS sudah_daftar_ulang,
  SUM(CASE WHEN po.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) AS hadir_ospek
FROM `tahun_akademik` ta
LEFT JOIN `pendaftar` p ON ta.id = p.tahun_akademik_id
LEFT JOIN `pengumuman_hasil` ph ON p.id = ph.pendaftar_id
LEFT JOIN `daftar_ulang` dr ON p.id = dr.pendaftar_id
LEFT JOIN `peserta_ospek` po ON p.id = po.pendaftar_id
GROUP BY ta.id, ta.tahun;

-- ------------------------------------------------------------
-- Stored Procedure: Generate No Pendaftaran
-- ------------------------------------------------------------
DELIMITER $$

CREATE PROCEDURE `generate_no_pendaftaran`(
  IN p_tahun_akademik_id INT,
  OUT p_no_pendaftaran VARCHAR(20)
)
BEGIN
  DECLARE v_tahun VARCHAR(4);
  DECLARE v_counter INT;
  
  SELECT LEFT(REPLACE(tahun, '/', ''), 4) INTO v_tahun 
  FROM tahun_akademik WHERE id = p_tahun_akademik_id;
  
  SELECT COUNT(*) + 1 INTO v_counter 
  FROM pendaftar WHERE tahun_akademik_id = p_tahun_akademik_id;
  
  SET p_no_pendaftaran = CONCAT('PMB', v_tahun, LPAD(v_counter, 5, '0'));
END$$

DELIMITER ;

-- ------------------------------------------------------------
-- Sample Data: Pendaftar
-- ------------------------------------------------------------
INSERT INTO `pendaftar` (
  `no_pendaftaran`, `tahun_akademik_id`, `prodi_id`,
  `nama_lengkap`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `agama`,
  `alamat`, `kelurahan`, `kecamatan`, `kota`, `provinsi`, `kode_pos`,
  `no_hp`, `email`, `password`,
  `nama_ayah`, `pekerjaan_ayah`, `nama_ibu`, `pekerjaan_ibu`, `no_hp_ortu`, `penghasilan_ortu`,
  `asal_sekolah`, `jurusan_sekolah`, `tahun_lulus`, `nilai_rata_rata`,
  `status`, `gelombang`, `tgl_submit`
) VALUES
('PMB20250001', 1, 1, 'Andi Pratama', '3201010101010001', 'Jakarta', '2006-01-01', 'L', 'Islam',
  'Jl. Merdeka No. 1', 'Kalijaga', 'Harjamukti', 'Cirebon', 'Jawa Barat', '45143',
  '081234567890', 'andi@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'Budi Pratama', 'PNS', 'Siti Aminah', 'Ibu Rumah Tangga', '081234567891', '3-5 Juta',
  'SMA Negeri 1 Cirebon', 'IPA', 2025, 88.50,
  'diterima', 1, NOW()),

('PMB20250002', 1, 2, 'Sari Dewi', '3201010101010002', 'Cirebon', '2006-03-15', 'P', 'Islam',
  'Jl. Siliwangi No. 45', 'Lemahwungkuk', 'Lemahwungkuk', 'Cirebon', 'Jawa Barat', '45111',
  '081298765432', 'sari@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'Hendra Dewi', 'Wiraswasta', 'Ratna Dewi', 'Guru', '081298765433', '1-3 Juta',
  'SMA Negeri 2 Cirebon', 'IPS', 2025, 85.00,
  'submitted', 1, NOW()),

('PMB20250003', 1, 3, 'Reza Firmansyah', '3201010101010003', 'Bandung', '2005-07-22', 'L', 'Islam',
  'Jl. Diponegoro No. 12', 'Pekalipan', 'Pekalipan', 'Cirebon', 'Jawa Barat', '45121',
  '085612345678', 'reza@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'Agus Firmansyah', 'Karyawan Swasta', 'Linda Sari', 'Perawat', '085612345679', '5-10 Juta',
  'SMA Negeri 3 Cirebon', 'IPA', 2025, 82.75,
  'ditolak', 1, NOW());

-- Sample pengumuman hasil
INSERT INTO `pengumuman_hasil` (`pendaftar_id`, `tahun_akademik_id`, `prodi_id`, `status_kelulusan`, `nomor_registrasi`, `catatan_resmi`) VALUES
(1, 1, 1, 'diterima', '2025TI0001', 'Selamat! Anda diterima di Program Studi Teknik Informatika.'),
(3, 1, 3, 'ditolak', NULL, 'Mohon maaf, Anda belum berhasil lolos seleksi berkas.');

-- Sample daftar ulang untuk yang diterima
INSERT INTO `daftar_ulang` (`pendaftar_id`, `no_transaksi`, `nominal_ukt`, `nominal_biaya_lain`, `total_bayar`, `metode_bayar`, `bank`, `no_rekening_tujuan`, `status_bayar`) VALUES
(1, 'TRX202500001', 5000000, 750000, 5750000, 'transfer_bank', 'BRI', '1234567890', 'menunggu');

-- Sample peserta ospek
-- (akan diisi setelah daftar ulang lunas)

-- ============================================================
-- END OF DATABASE SCRIPT
-- ============================================================
