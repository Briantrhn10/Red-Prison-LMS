# Red Prison - E-Learning UI Redesign Prompt untuk Google Stitch

Dokumen ini berisi panduan, struktur data, dan kebutuhan halaman (pages) untuk mendesain ulang antarmuka (UI) aplikasi **Red Prison** khusus untuk role **Guru (Teacher)** dan **Siswa (Student)**. Sistem ini menggunakan PHP native dan MySQL, sehingga desain UI diharapkan berupa HTML, CSS (Vanilla atau Framework yang relevan), dan Javascript yang siap diintegrasikan.

Tujuan utama: Membuat tampilan modern, interaktif, responsif, dan memberikan pengalaman (User Experience) yang mirip dengan platform e-learning populer (seperti Google Classroom, Canvas, atau Moodle).

---

## 🎨 Panduan Desain & Estetika (Design Guidelines)
1. **Gaya Visual (Style)**: Clean, modern, "glassmorphism" ringan, shadow yang lembut (soft drop-shadows), dan sudut membulat (rounded corners).
2. **Tema (Theme)**: Mendukung Light Mode (default) dan Dark Mode.
3. **Warna (Color Palette)**: 
   - Primary: Biru Elektrik atau Indigo modern (misal: `#4F46E5` atau `#2563EB`)
   - Surface: Putih `#FFFFFF` (Light) atau Abu-abu gelap `#1E293B` (Dark)
   - Background: Abu-abu sangat terang `#F8FAFC` (Light) atau Hitam `#0F172A` (Dark)
   - Status: Hijau (Hadir/Sukses), Kuning/Oranye (Sakit/Menunggu), Merah (Alpa/Terlambat/Gagal).
4. **Tipografi**: Gunakan font modern tanpa kait (Sans-serif) seperti *Inter*, *Roboto*, atau *Outfit*.

---

## 🗄️ Model Data Utama (Backend Referensi)
Desain UI harus mengakomodasi data berikut (sesuai struktur tabel database):
- **Users**: Nama, Role (admin/guru, murid), NIP/NIS, Email, Foto Profil.
- **Kelas & Mata Pelajaran (Mapel)**: Tingkat, Nama Kelas, Nama Pelajaran.
- **Absensi**: Status Kehadiran (Hadir, Sakit, Izin, Alpa), Tanggal, Waktu Absen.
- **Materi**: Judul, Deskripsi, File Pendukung (PDF/Doc), Tanggal Upload, Guru Pengunggah.
- **Tugas**: Judul, Deskripsi, File Pendukung, Deadline (Batas Waktu).
- **Pengumpulan Tugas**: File dari Siswa, Komentar, Nilai (0-100), Status (Menunggu Penilaian, Dinilai).

---

## 👨‍🏫 Tampilan & Fungsionalitas Guru (Teacher View)

### 1. Dashboard Guru (`dashboard_guru.php`)
- **Header**: Sapaan pengguna, kotak pencarian, ikon notifikasi, ikon dark mode, profil.
- **Stat Cards (Ringkasan Data)**: Total Siswa diajar, Persentase Kehadiran hari ini, Total Materi, Jumlah Tugas Menunggu Penilaian.
- **Widget Check-in Staf**: Tombol besar untuk mencatat kehadiran guru saat tiba di sekolah.
- **Tabel Log Absensi Terbaru**: Daftar siswa yang baru saja absen hari ini lengkap dengan badge status.
- **Quick Actions (Aksi Cepat)**: Tombol "Unggah Materi Baru", "Buat Tugas Baru", "Cetak Laporan".

### 2. Manajemen Materi (`materi_guru.php`)
- **Layout**: Grid layout berupa "Card" untuk masing-masing materi atau tampilan "List/Tabel".
- **Fitur Utama**: Tombol *Add New* membuka Modal/Slide-over form (Input: Judul, Kelas/Mapel, Deskripsi, File Upload).
- **Card Materi**: Menampilkan ikon dokumen, judul materi, tanggal diunggah, dan tombol aksi (Edit, Hapus, Download).

### 3. Manajemen Tugas & Penilaian (`tugas_guru.php`)
- **Daftar Tugas**: Tampilan card/tabel untuk tugas yang aktif. Menampilkan judul, deadline, dan progres (berapa murid yang sudah mengumpulkan).
- **Review Submission**: Halaman atau Modal khusus saat guru mengklik suatu tugas. Berisi daftar siswa yang mengumpulkan tugas, link download file siswa, kolom input nilai, dan kolom input feedback/komentar. Status otomatis berubah menjadi "Dinilai" setelah nilai di-submit.

### 4. Laporan Absensi (`absensi_guru.php`)
- **Filter**: Dropdown untuk memilih Kelas, Bulan, dan Tahun.
- **Tabel Laporan**: Tabel matriks (Siswa vs Tanggal) dengan indikator warna (H: Hijau, S: Kuning, I: Biru, A: Merah).
- **Export**: Tombol Export ke PDF atau Excel.

---

## 👨‍🎓 Tampilan & Fungsionalitas Siswa (Student View)

### 1. Dashboard Siswa (`dashboard_murid.php`)
- **Header**: Pencarian, Notifikasi, Profil.
- **Widget Kehadiran Harian**: Tombol "Check-in Kelas" besar (jika belum absen hari ini), berubah menjadi informasi "Anda Hadir" jika sudah.
- **To-Do List (Deadline Terdekat)**: Daftar tugas yang belum dikerjakan dan akan segera jatuh tempo (diurutkan berdasarkan deadline terdekat).
- **Feed Pembaruan**: Daftar materi terbaru yang diunggah oleh guru di kelas mereka.

### 2. Ruang Materi (`materi_murid.php`)
- **Tampilan Grid**: Menampilkan daftar pelajaran. Jika di-klik, masuk ke daftar materi/modul.
- **Aksi**: Tombol untuk membaca deskripsi dan mengunduh file materi.

### 3. Ruang Tugas (`tugas_murid.php`)
- **Daftar Tugas**: Dipisah menjadi dua tab: "Belum Dikerjakan" dan "Selesai".
- **Form Pengumpulan**: Modal atau panel untuk mengunggah tugas (File attachment) beserta kolom komentar opsional untuk guru.
- **Status Badges**: Indikator apakah tugas tersebut "Selesai Tepat Waktu", "Terlambat", "Menunggu Nilai", atau "Sudah Dinilai".

### 4. Rapor & Nilai (`nilai_murid.php`)
- **Ringkasan Nilai**: Rata-rata nilai keseluruhan.
- **Tabel Rincian**: Daftar tugas yang telah dinilai beserta nilai, komentar/feedback dari guru.

---

## 🧩 Komponen UI yang Diperlukan (Komponen Reusable)
Google Stitch mohon untuk meng-generate komponen UI berikut yang dapat digunakan ulang di seluruh halaman:
1. **Sidebar Navigation**: Menu di kiri yang dapat di-collapse, dengan ikon yang jelas (misal: FontAwesome/FeatherIcons). Highlight menu yang sedang aktif.
2. **Top App Bar**: Barisan atas untuk Pencarian, Toggle Tema (Light/Dark), Toggle Sidebar (mobile), dan Profile Dropdown (Profil, Logout).
3. **Data Table**: Tabel dengan styling modern, hover effect pada baris, pagination, dan responsif (scroll horizontal di mobile).
4. **Modal / Dialog Form**: Pop-up untuk form tambah data, edit data, dan konfirmasi hapus dengan animasi fade/scale in.
5. **Cards**: Komponen kotak untuk menyajikan rangkuman data atau item (materi/tugas) dengan sedikit border-radius dan shadow saat di-hover.
6. **Status Badges**: Label kecil berwarna (Pill-shaped) untuk status (contoh: `<span class="badge badge-success">Hadir</span>`).
7. **Form Elements**: Input text, textarea, select, dan file upload area (drag & drop zone) dengan styling yang rapi dan focus-states yang jelas.

---

Mohon gunakan dokumen ini sebagai referensi utama dalam pembuatan layout dan interaksi pada *Google Stitch*. Desain harus berorientasi pada kemudahan guru dalam mengelola kelas, dan kemudahan siswa dalam belajar serta melacak progres mereka.
