<?php
require_once 'includes/db.php';

// Turn off foreign key checks to truncate easily
$conn->query("SET FOREIGN_KEY_CHECKS = 0");
$conn->query("TRUNCATE TABLE pengumpulan_tugas");
$conn->query("TRUNCATE TABLE tugas");
$conn->query("TRUNCATE TABLE materi");
$conn->query("TRUNCATE TABLE absensi");
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

echo "Membersihkan data aktivitas lama...\n";

// Get all kelas_mapel with their classes and teachers
$km_query = $conn->query("SELECT * FROM kelas_mapel");
$all_km = [];
while($row = $km_query->fetch_assoc()) {
    $all_km[] = $row;
}

// Get all murid grouped by kelas_id
$murid_query = $conn->query("SELECT id, kelas_id, nama FROM users WHERE role='murid' AND kelas_id IS NOT NULL");
$murid_by_kelas = [];
while($m = $murid_query->fetch_assoc()) {
    $murid_by_kelas[$m['kelas_id']][] = $m;
}

$hari_ini = time();
$status_options = ['Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Sakit', 'Izin', 'Alpa']; // 80% Hadir

$total_absensi = 0;
$total_materi = 0;
$total_tugas = 0;
$total_pengumpulan = 0;

echo "Mulai men-generate data aktivitas untuk seminggu terakhir...\n";

foreach ($all_km as $km) {
    $km_id = $km['id'];
    $kelas_id = $km['kelas_id'];
    $guru_id = $km['guru_id'];
    
    if(!isset($murid_by_kelas[$kelas_id])) continue;
    $murid_list = $murid_by_kelas[$kelas_id];
    
    // Generate Absensi untuk 5 hari kerja (anggap 1 minggu kebelakang)
    for ($i = 0; $i < 5; $i++) {
        // Random days in the last 7 days
        $tanggal_absen = date('Y-m-d', strtotime("-$i days"));
        
        foreach ($murid_list as $m) {
            $status = $status_options[array_rand($status_options)];
            $jam_absen = sprintf('%02d:%02d:%02d', rand(7,8), rand(0,59), rand(0,59));
            $waktu_absen = $tanggal_absen . ' ' . $jam_absen;
            
            $sql_absen = "INSERT INTO absensi (user_id, kelas_mapel_id, tanggal, status, waktu_absen) VALUES ({$m['id']}, $km_id, '$tanggal_absen', '$status', '$waktu_absen')";
            $conn->query($sql_absen);
            $total_absensi++;
        }
    }
    
    // Generate Materi (1-2 per mapel)
    $num_materi = rand(1, 2);
    for ($i = 1; $i <= $num_materi; $i++) {
        $hari_mundur = rand(1, 7);
        $waktu_materi = date('Y-m-d H:i:s', strtotime("-$hari_mundur days"));
        $judul = "Materi Bab $i: Pendahuluan dan Konsep Dasar";
        $desc = "Silakan pelajari materi bab ini sebelum pertemuan kita berikutnya. Terdapat rangkuman dan contoh soal yang bisa dipelajari.";
        
        $sql_materi = "INSERT INTO materi (guru_id, kelas_mapel_id, judul, deskripsi, created_at) VALUES ($guru_id, $km_id, '$judul', '$desc', '$waktu_materi')";
        $conn->query($sql_materi);
        $total_materi++;
    }
    
    // Generate Tugas (1 per mapel)
    $hari_mundur_tugas = rand(2, 6);
    $waktu_tugas = date('Y-m-d H:i:s', strtotime("-$hari_mundur_tugas days"));
    $deadline = date('Y-m-d 23:59:59', strtotime("-$hari_mundur_tugas days + 3 days")); // deadline 3 hari setelahnya
    $judul_tugas = "Tugas Evaluasi Bab 1";
    $desc_tugas = "Kerjakan soal evaluasi di buku halaman 12, tulis di kertas folio dan kumpulkan di sini.";
    
    $conn->query("INSERT INTO tugas (guru_id, kelas_mapel_id, judul, deskripsi, deadline, created_at) VALUES ($guru_id, $km_id, '$judul_tugas', '$desc_tugas', '$deadline', '$waktu_tugas')");
    $tugas_id = $conn->insert_id;
    $total_tugas++;
    
    // Generate Pengumpulan Tugas
    foreach ($murid_list as $m) {
        // 90% mengumpulkan
        if (rand(1, 100) <= 90) {
            $waktu_kumpul = date('Y-m-d H:i:s', strtotime($waktu_tugas . ' + ' . rand(1, 48) . ' hours'));
            // Nilai random 65-100
            $nilai = rand(65, 100);
            $komentar = "Tugas dari " . $m['nama'];
            
            $sql_kumpul = "INSERT INTO pengumpulan_tugas (tugas_id, murid_id, komentar, nilai, status, submitted_at) VALUES ($tugas_id, {$m['id']}, '$komentar', $nilai, 'Dinilai', '$waktu_kumpul')";
            $conn->query($sql_kumpul);
            $total_pengumpulan++;
        }
    }
}

echo "✅ Berhasil men-generate:\n";
echo "- $total_absensi data absensi\n";
echo "- $total_materi data materi\n";
echo "- $total_tugas data tugas\n";
echo "- $total_pengumpulan data pengumpulan tugas\n";

?>
