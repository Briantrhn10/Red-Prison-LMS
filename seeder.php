<?php
require_once 'includes/db.php';

// Matikan foreign key checks sementara agar bisa TRUNCATE
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

// Truncate tables
$tables = ['pengumpulan_tugas', 'tugas', 'materi', 'absensi', 'kelas_mapel', 'mata_pelajaran', 'kelas', 'users'];
foreach ($tables as $table) {
    $conn->query("TRUNCATE TABLE $table");
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");

echo "Tables truncated.\n";

$password_hash = password_hash('admin', PASSWORD_BCRYPT);
// 1. Insert Admin
$conn->query("INSERT INTO users (role, nip_nis, nama, email, password) VALUES ('admin', 'ADMIN001', 'Administrator', 'admin@gmail.com', '$password_hash')");
echo "Admin inserted.\n";

// 2. Insert Mata Pelajaran
$mapel_names = [
    'Matematika', 'Bahasa Indonesia', 'Bahasa Inggris', 'Fisika', 'Kimia', 
    'Biologi', 'Sejarah', 'Geografi', 'Ekonomi', 'Sosiologi', 
    'Pendidikan Agama', 'PPKn', 'Penjasorkes', 'Seni Budaya', 'Prakarya'
];

$mapel_ids = [];
foreach ($mapel_names as $m) {
    $conn->query("INSERT INTO mata_pelajaran (nama_pelajaran, deskripsi) VALUES ('$m', 'Mata Pelajaran $m')");
    $mapel_ids[$m] = $conn->insert_id;
}
echo "Mata Pelajaran inserted.\n";

// 3. Insert Kelas
$tingkatan = ['10', '11', '12'];
$paralel = ['A', 'B', 'C', 'D', 'E'];
$kelas_ids = []; // [tingkat][paralel] = id

foreach ($tingkatan as $t) {
    foreach ($paralel as $p) {
        $nama_kelas = $t . ' ' . $p;
        $conn->query("INSERT INTO kelas (tingkat, nama_kelas) VALUES ('$t', '$p')");
        $kelas_ids[$t][$p] = $conn->insert_id;
    }
}
echo "Kelas inserted.\n";

// 4. Insert Gurus & Jadwal (Kelas_Mapel)
// The user requested a different teacher for each subject per grade level.
// "setiap tingkatan kelas beda guru nya misal kelas 10 guru matematika nya si ginting"

// Indonesian Last Names for variation
$last_names = ['Ginting', 'Sanjaya', 'Wijaya', 'Pratama', 'Saputra', 'Siregar', 'Hutagalung', 'Simanjuntak', 'Pangestu', 'Kusuma', 'Sari', 'Lestari', 'Wahyuni', 'Setiawan', 'Nugroho', 'Baskoro', 'Sutrisno', 'Hidayat', 'Purnama', 'Wibowo'];

$guru_count = 1;
foreach ($tingkatan as $t) {
    foreach ($mapel_names as $m) {
        $nama_guru = "Guru " . $m . " Kelas " . $t . " " . $last_names[array_rand($last_names)];
        $email = strtolower(str_replace(' ', '', $m)) . $t . "@gmail.com";
        $nip = "G" . str_pad($guru_count, 4, '0', STR_PAD_LEFT);
        
        $pass_hash = password_hash(strtolower(str_replace(' ', '', $m)), PASSWORD_BCRYPT);
        
        $conn->query("INSERT INTO users (role, nip_nis, nama, email, password) VALUES ('guru', '$nip', '$nama_guru', '$email', '$pass_hash')");
        $guru_id = $conn->insert_id;
        
        // Map this guru to all classes of this grade level for this subject
        foreach ($paralel as $p) {
            $k_id = $kelas_ids[$t][$p];
            $m_id = $mapel_ids[$m];
            $conn->query("INSERT INTO kelas_mapel (kelas_id, mapel_id, guru_id) VALUES ($k_id, $m_id, $guru_id)");
        }
        $guru_count++;
    }
}
echo "Guru dan Jadwal (Kelas_Mapel) inserted.\n";

// 5. Insert Siswa
$first_names = ['Budi', 'Siti', 'Agus', 'Sri', 'Ahmad', 'Putri', 'Rizky', 'Ayu', 'Wahyu', 'Dewi', 'Indra', 'Ratna', 'Dwi', 'Novi', 'Fajar', 'Sari', 'Eko', 'Rini', 'Hadi', 'Fitri', 'Bagus', 'Dian', 'Arif', 'Nina', 'Iwan', 'Rina', 'Joko', 'Yuni', 'Yudi', 'Lina', 'Andi', 'Ratih', 'Teguh', 'Nur', 'Hendrik', 'Wulan', 'Dimas', 'Citra', 'Ilham', 'Tari'];

$siswa_count = 1;
foreach ($tingkatan as $t) {
    foreach ($paralel as $p) {
        $k_id = $kelas_ids[$t][$p];
        $jumlah_siswa = rand(15, 20);
        
        for ($i = 0; $i < $jumlah_siswa; $i++) {
            $nama_siswa = $first_names[array_rand($first_names)] . ' ' . $last_names[array_rand($last_names)];
            $nis = "S" . str_pad($siswa_count, 5, '0', STR_PAD_LEFT);
            $email = "siswa" . $siswa_count . "@gmail.com";
            $pass_hash = password_hash("siswa123", PASSWORD_BCRYPT);
            
            $conn->query("INSERT INTO users (role, nip_nis, nama, email, password, kelas_id) VALUES ('murid', '$nis', '$nama_siswa', '$email', '$pass_hash', $k_id)");
            $siswa_count++;
        }
    }
}

echo "Murid inserted. Total murid: " . ($siswa_count - 1) . "\n";
echo "Seeding completed successfully!\n";
?>
