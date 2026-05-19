# 🎓 SISTEM PMB UNIVERSITAS
### Penerimaan Mahasiswa Baru — Website PHP + MySQL

---

## 📁 STRUKTUR FILE

```
pmb/
├── index.php              ← Halaman utama (landing page)
├── daftar.php             ← Form pendaftaran 4 langkah
├── login.php              ← Login mahasiswa
├── logout.php             ← Logout mahasiswa
├── dashboard.php          ← Dashboard mahasiswa
├── upload-dokumen.php     ← Upload dokumen persyaratan
├── daftar-ulang.php       ← Daftar ulang & pembayaran
├── submit-berkas.php      ← Handler submit berkas
├── info-ospek.php         ← Informasi OSPEK
│
├── config/
│   └── database.php       ← Konfigurasi DB & helper functions
│
├── admin/
│   ├── login.php          ← Login admin
│   ├── logout.php         ← Logout admin
│   ├── index.php          ← Dashboard admin
│   └── seleksi-berkas.php ← Seleksi berkas pendaftar
│
├── uploads/               ← Folder upload (buat manual)
│   ├── dokumen/
│   └── bukti/
│
└── pmb_database.sql       ← File SQL untuk database
```

---

## 🚀 CARA INSTALASI

### 1. Persiapan
- Install **XAMPP / WAMPP / Laragon** (PHP 8.0+, MySQL 5.7+)
- Copy seluruh folder ke `htdocs/pmb` (XAMPP) atau `www/pmb` (WAMPP)

### 2. Buat Database
1. Buka **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Klik tab **SQL** atau **Import**
3. Import file `pmb_database.sql`
4. Database `pmb_universitas` akan otomatis dibuat

### 3. Konfigurasi Database
Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');   // Host database
define('DB_USER', 'root');        // Username MySQL
define('DB_PASS', '');            // Password MySQL (kosong untuk XAMPP default)
define('DB_NAME', 'pmb_universitas');
define('APP_URL', 'http://localhost/pmb');  // URL aplikasi
```

### 4. Buat Folder Upload
Di dalam folder `pmb/`, buat struktur folder:
```
uploads/
├── dokumen/
└── bukti/
```
Atau jalankan di terminal:
```bash
mkdir -p uploads/dokumen uploads/bukti
chmod 755 uploads uploads/dokumen uploads/bukti
```

### 5. Akses Aplikasi
- **Halaman Utama:** `http://localhost/pmb`
- **Admin Panel:** `http://localhost/pmb/admin/login.php`

---

## 🔐 AKUN DEFAULT

### Admin
| Username | Password | Role |
|----------|----------|------|
| `superadmin` | `password` | Super Admin |
| `admin` | `password` | Admin |

> ⚠️ **Ganti password setelah instalasi!**

### Mahasiswa Demo
| Email | Password |
|-------|----------|
| `andi@email.com` | `password` |
| `sari@email.com` | `password` |

---

## 🔄 ALUR SISTEM

```
[Mahasiswa]                    [Admin]
     │                            │
     ▼                            │
Pendaftaran Online ──────────────►│
(daftar.php)                      │
     │                            │
     ▼                            │
Upload Dokumen                    │
(upload-dokumen.php)              │
     │                            │
     ▼                            │
Submit Berkas ───────────────────►│
(submit-berkas.php)               ▼
                            Seleksi Berkas
                          (admin/seleksi-berkas.php)
                                  │
                          ┌───────┴───────┐
                          ▼               ▼
                       Diterima       Ditolak
                          │               │
                          ▼               ▼
                    Pengumuman       Pengumuman
                       Hasil           Hasil
                          │
                          ▼
                     Daftar Ulang &
                     Pembayaran UKT
                    (daftar-ulang.php)
                          │
                          ▼
                   Verifikasi Bayar ──►[Admin]
                          │
                          ▼
                   OSPEK & Orientasi
                    (info-ospek.php)
```

---

## 📊 FITUR UTAMA

### Mahasiswa
- ✅ Pendaftaran online 4 langkah (step-by-step)
- ✅ Upload dokumen persyaratan (drag & drop)
- ✅ Dashboard status pendaftaran real-time
- ✅ Tracking alur PMB visual
- ✅ Pengumuman hasil seleksi
- ✅ Daftar ulang & upload bukti bayar
- ✅ Informasi OSPEK lengkap

### Admin
- ✅ Dashboard statistik (total, diterima, ditolak, bayar)
- ✅ Manajemen pendaftar dengan filter & pencarian
- ✅ Seleksi berkas dengan modal review
- ✅ Auto-generate pengumuman hasil
- ✅ Verifikasi pembayaran
- ✅ Statistik per program studi

---

## 🗄️ TABEL DATABASE

| Tabel | Fungsi |
|-------|--------|
| `admin` | Data pengguna admin |
| `program_studi` | Daftar program studi |
| `tahun_akademik` | Jadwal & tahun PMB |
| `pendaftar` | Data utama pendaftar |
| `dokumen_pendaftar` | Dokumen yang diupload |
| `seleksi_berkas` | Hasil review dokumen |
| `pengumuman_hasil` | Hasil kelulusan seleksi |
| `daftar_ulang` | Data & status pembayaran |
| `peserta_ospek` | Data peserta OSPEK |
| `notifikasi` | Notifikasi mahasiswa |
| `pengumuman_umum` | Pengumuman di landing page |

---

## 🎨 TEKNOLOGI

- **Backend:** PHP 8.0+ (PDO, OOP)
- **Database:** MySQL / MariaDB
- **Frontend:** Bootstrap 5.3, Font Awesome 6.4
- **Font:** Plus Jakarta Sans, Playfair Display
- **Warna:** Dominan biru muda elegan

---

## 📌 CATATAN PENGEMBANGAN

Halaman yang perlu dibuat untuk versi lengkap:
- `pengumuman-hasil.php` — halaman lihat pengumuman
- `admin/pendaftar.php` — list lengkap pendaftar
- `admin/pengumuman.php` — kelola pengumuman hasil
- `admin/daftar-ulang.php` — verifikasi pembayaran
- `admin/ospek.php` — manajemen OSPEK
- `cek-status.php` — cek status tanpa login
- `laporan.php` — export Excel/PDF

---

*Dibuat untuk sistem PMB Universitas — Bootstrap 5, Elegan, Biru Muda*
