<?php
require_once 'includes/db.php';

echo "Memulai seeding data absensi harian guru untuk 7 hari terakhir...\n";

// Mengambil semua guru
$guru_query = $conn->query("SELECT id FROM users WHERE role='guru'");
$guru_list = [];
while ($row = $guru_query->fetch_assoc()) {
    $guru_list[] = $row['id'];
}

if (count($guru_list) == 0) {
    die("Tidak ada data guru ditemukan.\n");
}

$status_options = ['Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Hadir', 'Sakit', 'Izin', 'Alpa']; // ~90% Hadir

$total_absensi_guru = 0;

for ($i = 0; $i < 7; $i++) {
    // Generate untuk 7 hari terakhir
    $tanggal_absen = date('Y-m-d', strtotime("-$i days"));
    
    // Lewati akhir pekan (Sabtu & Minggu) jika mau, tapi tidak apa-apa karena random 7 days.
    // Opsional: Cek jika akhir pekan
    $day_of_week = date('N', strtotime($tanggal_absen));
    if ($day_of_week >= 6) {
        continue; // Lewati Sabtu & Minggu
    }

    foreach ($guru_list as $guru_id) {
        // Cek apakah sudah ada absen untuk tanggal ini agar tidak duplikat
        $cek = $conn->query("SELECT id FROM absensi WHERE user_id=$guru_id AND tanggal='$tanggal_absen' AND kelas_mapel_id IS NULL");
        if ($cek->num_rows == 0) {
            $status = $status_options[array_rand($status_options)];
            // Jam absen antara 06:15:00 hingga 07:30:00
            $jam_absen = sprintf('%02d:%02d:%02d', 6 + rand(0, 1), rand(0, 59), rand(0, 59)); 
            if ((int)substr($jam_absen, 0, 2) == 7 && (int)substr($jam_absen, 3, 2) > 30) {
                $jam_absen = '07:15:00'; // Batasi maks jam 7:30
            }
            $waktu_absen = $tanggal_absen . ' ' . $jam_absen;

            $sql = "INSERT INTO absensi (user_id, kelas_mapel_id, tanggal, status, waktu_absen) 
                    VALUES ($guru_id, NULL, '$tanggal_absen', '$status', '$waktu_absen')";
            
            if ($conn->query($sql)) {
                $total_absensi_guru++;
            }
        }
    }
}

echo "✅ Selesai! Berhasil men-generate $total_absensi_guru data absensi harian guru.\n";
?>
