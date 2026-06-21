<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';

// --- Logika Peringatan Deadline Otomatis untuk Murid ---
if ($role == 'murid') {
    // Cari tugas yang deadline-nya dalam 24 jam ke depan, dan murid belum kumpul
    $query_tugas = "
        SELECT t.id, t.judul, t.deadline 
        FROM tugas t
        JOIN kelas_mapel km ON t.kelas_mapel_id = km.id
        JOIN users u ON u.kelas_id = km.kelas_id
        LEFT JOIN pengumpulan_tugas pt ON t.id = pt.tugas_id AND pt.murid_id = u.id
        WHERE u.id = $user_id 
        AND pt.id IS NULL 
        AND t.deadline > NOW() 
        AND t.deadline <= DATE_ADD(NOW(), INTERVAL 1 DAY)
    ";
    $res_tugas = $conn->query($query_tugas);
    if ($res_tugas && $res_tugas->num_rows > 0) {
        while($tg = $res_tugas->fetch_assoc()) {
            $tugas_id = $tg['id'];
            $judul = $tg['judul'];
            $deadline_time = date('H:i', strtotime($tg['deadline']));
            $deadline_date = date('d M Y', strtotime($tg['deadline']));
            
            $pesan_reminder = "Peringatan: Deadline tugas \"" . $judul . "\" adalah $deadline_date jam $deadline_time!";
            $link_url = "tugas_murid.php?view_id=" . $tugas_id;
            
            // Cek apakah notifikasi reminder ini sudah pernah dibuat sebelumnya
            $cek_notif = $conn->query("SELECT id FROM notifikasi WHERE user_id=$user_id AND link_url='$link_url' AND pesan LIKE 'Peringatan:%'");
            if ($cek_notif->num_rows == 0) {
                // Buat notifikasi peringatan
                $pesan_reminder_db = $conn->real_escape_string($pesan_reminder);
                $conn->query("INSERT INTO notifikasi (user_id, pesan, link_url) VALUES ($user_id, '$pesan_reminder_db', '$link_url')");
            }
        }
    }
    
    // --- Logika Peringatan Kehadiran Kritis ---
    // Cek kehadiran 7 hari terakhir
    $cek_absen = $conn->query("
        SELECT COUNT(*) as jml_hadir 
        FROM absensi 
        WHERE user_id=$user_id 
        AND status='Hadir' 
        AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    if ($cek_absen) {
        $jml_hadir = $cek_absen->fetch_assoc()['jml_hadir'];
        // Jika dalam 7 hari terakhir hanya hadir <= 1 kali (sangat jarang)
        if ($jml_hadir <= 1) {
            $pesan_absen = "Peringatan: Sistem mendeteksi tingkat kehadiran Anda sangat rendah akhir-akhir ini. Segera perbaiki!";
            $link_absen = "dashboard_murid.php";
            // Cek apakah sudah diingatkan hari ini
            $cek_notif_absen = $conn->query("SELECT id FROM notifikasi WHERE user_id=$user_id AND link_url='$link_absen' AND DATE(created_at) = CURDATE() AND pesan LIKE 'Peringatan:%'");
            if ($cek_notif_absen->num_rows == 0) {
                $conn->query("INSERT INTO notifikasi (user_id, pesan, link_url) VALUES ($user_id, '$pesan_absen', '$link_absen')");
            }
        }
    }
    // ------------------------------------------
}
// --------------------------------------------------------

$query = "SELECT * FROM notifikasi WHERE user_id=$user_id ORDER BY created_at DESC LIMIT 15";
$result = $conn->query($query);
$notifs = [];
$unread_count = 0;

if ($result) {
    while($row = $result->fetch_assoc()) {
        $notifs[] = $row;
        if ($row['is_read'] == 0) $unread_count++;
    }
}

echo json_encode([
    'status' => 'success',
    'unread_count' => $unread_count,
    'data' => $notifs
]);
?>
