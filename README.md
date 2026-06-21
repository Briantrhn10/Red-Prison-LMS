# Red Prison LMS (Learning Management System)

Red Prison adalah sistem manajemen pembelajaran (LMS) dan sistem absensi modern yang dibangun khusus untuk memudahkan interaksi antara guru dan siswa di sekolah. Berawal dari sistem absensi cerdas, aplikasi ini telah berkembang menjadi platform lengkap untuk mendistribusikan materi pelajaran, mengelola tugas, hingga rekapitulasi kehadiran dan nilai yang transparan.

## ✨ Fitur Utama

### 🎓 Untuk Siswa (Murid)
- **Dashboard Cerdas:** Ringkasan mata pelajaran, tugas yang belum selesai, dan notifikasi terbaru.
- **Notifikasi Real-time:** Menerima pemberitahuan langsung saat guru mengunggah materi baru, memberikan nilai, atau jika persentase kehadiran sedang kritis.
- **Materi Pelajaran:** Akses materi pembelajaran per mata pelajaran.
- **Pengumpulan Tugas:** Mengumpulkan tugas dengan mudah dan melihat status penilaian.
- **Rekap Nilai & Rapor:** Melihat riwayat nilai secara keseluruhan.
- **Check-in Kehadiran:** Mencatat kehadiran harian.

### 👨‍🏫 Untuk Guru
- **Manajemen Kelas:** Mengelola daftar siswa di kelas yang diajarkan.
- **Distribusi Materi:** Mengunggah dan membagikan materi pelajaran (Mendukung Dokumen PDF dll).
- **Kelola Tugas & Penilaian:** Membuat tugas, menentukan tenggat waktu (*deadline*), dan memberikan nilai langsung dari sistem.
- **Rekap Absensi Kelas:** Memantau tingkat kehadiran siswa di kelasnya.
- **Notifikasi Otomatis:** Sistem memberikan peringatan kepada siswa H-1 sebelum *deadline* tugas berakhir.

### 🛡️ Untuk Administrator
- **Manajemen Pengguna:** Mengelola data Master untuk Murid dan Guru.
- **Manajemen Kelas & Jadwal:** Menetapkan Guru ke mata pelajaran dan kelas tertentu.
- **Broadcast Pengumuman:** Mengirimkan pesan atau pengumuman massal kepada seluruh siswa dan guru secara instan.
- **Keamanan Akun:** Fitur *Reset Password* langsung dari halaman Admin untuk siswa/guru yang lupa kata sandi.

## 🛠️ Teknologi yang Digunakan
- **Backend:** PHP Native (versi 7.4 / 8.x)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3 (Vanilla), JavaScript
- **Desain UI:** Kustom dengan dukungan Dark/Light Mode, layout responsif, dan interaksi yang halus.

## 🚀 Cara Instalasi

1. **Clone Repository:**
   ```bash
   git clone https://github.com/USERNAME_ANDA/red-prison-lms.git
   cd red-prison-lms
   ```
2. **Siapkan Database:**
   - Buat database baru di MySQL dengan nama `db_red_prison`.
   - *Import* file `database.sql` ke dalam database tersebut.
3. **Konfigurasi Database:**
   - Buka file `includes/db.php`.
   - Sesuaikan *username* dan *password* MySQL Anda (biasanya `root` tanpa password di XAMPP).
   ```php
   $host = 'localhost';
   $user = 'root';
   $pass = ''; 
   $dbname = 'db_red_prison';
   ```
4. **Jalankan Server:**
   Anda bisa menggunakan XAMPP (taruh folder di `htdocs`) atau menggunakan PHP Built-in server:
   ```bash
   php -S localhost:8000
   ```
   Akses `http://localhost:8000` di *browser* Anda.

## 👥 Akun Demo (Default)
Silakan gunakan akun berikut untuk mencoba fitur-fiturnya:
- **Siswa:** NIS `S00001` (Pass: `password123`)
- **Guru:** Email `matematika10@gmail.com` (Pass: `password123`)
- **Admin:** Email `admin@sekolah.com` (Pass: `password123`)

---
*Dibangun dengan ❤️ untuk pendidikan masa depan.*
