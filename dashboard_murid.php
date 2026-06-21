<?php
session_start();
require_once 'includes/db.php';

// Cek apakah sudah login dan role adalah murid
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'murid') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];

// Dapatkan data murid
$query_user = $conn->query("SELECT kelas_id, face_descriptor FROM users WHERE id=$user_id");
$row_user = $query_user->fetch_assoc();
$kelas_id = $row_user['kelas_id'] ?? 0;
$face_descriptor_json = $row_user['face_descriptor'];

$nama_kelas_display = "Belum Ada Kelas";
if ($kelas_id > 0) {
    $k = $conn->query("SELECT tingkat, nama_kelas FROM kelas WHERE id=$kelas_id")->fetch_assoc();
    if ($k) {
        $nama_kelas_display = "Kelas " . $k['tingkat'] . " " . $k['nama_kelas'];
    }
}

// Handle Absensi Check-in (Opsional jika masih butuh check-in global, atau bisa dihilangkan)
$pesan_absen = '';
if (isset($_POST['checkin'])) {
    $hari_ini = date('Y-m-d');
    
    // Cek apakah sudah absen hari ini
    $cek_absen = $conn->query("SELECT * FROM absensi WHERE user_id=$user_id AND tanggal='$hari_ini' AND kelas_mapel_id IS NULL");
    if ($cek_absen->num_rows > 0) {
        $pesan_absen = "<div class='badge badge-warning' style='padding:10px; margin-bottom:15px;'>Anda sudah melakukan check-in hari ini!</div>";
    } else {
        $status = $_POST['status_absen'];
        $sql = "INSERT INTO absensi (user_id, tanggal, status) VALUES ($user_id, '$hari_ini', '$status')";
        if ($conn->query($sql) === TRUE) {
            $pesan_absen = "<div class='badge badge-success' style='padding:10px; margin-bottom:15px;'>Check-in berhasil (" . htmlspecialchars($status) . ").</div>";
        } else {
            $pesan_absen = "<div class='badge badge-danger' style='padding:10px; margin-bottom:15px;'>Gagal check-in.</div>";
        }
    }
}

// Mengambil Daftar Mata Pelajaran sesuai Kelas
$mapel_list = [];
if ($kelas_id > 0) {
    $m_query = $conn->query("
        SELECT km.id as kelas_mapel_id, m.nama_pelajaran, u.nama as guru_nama
        FROM kelas_mapel km
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        JOIN users u ON km.guru_id = u.id
        WHERE km.kelas_id = $kelas_id
    ");
    while($r = $m_query->fetch_assoc()) {
        $mapel_list[] = $r;
    }
}

// Mengambil materi terbaru dari kelas ini
$materi_terbaru = null;
if ($kelas_id > 0) {
    $materi_terbaru = $conn->query("
        SELECT m.*, mp.nama_pelajaran 
        FROM materi m 
        JOIN kelas_mapel km ON m.kelas_mapel_id = km.id
        JOIN mata_pelajaran mp ON km.mapel_id = mp.id
        WHERE km.kelas_id = $kelas_id 
        ORDER BY m.created_at DESC LIMIT 3
    ");
}

// Mengambil tugas terbaru dari kelas ini
$tugas_list = null;
if ($kelas_id > 0) {
    $tugas_list = $conn->query("
        SELECT t.*, mp.nama_pelajaran 
        FROM tugas t 
        JOIN kelas_mapel km ON t.kelas_mapel_id = km.id
        JOIN mata_pelajaran mp ON km.mapel_id = mp.id
        WHERE km.kelas_id = $kelas_id AND t.deadline > NOW()
        ORDER BY t.deadline ASC LIMIT 3
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Murid - Red Prison</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Cari materi atau tugas...">
            </div>
            <div class="topbar-actions">
                <span class="badge badge-primary" style="font-size: 0.9rem;"><i class="fas fa-chalkboard-teacher"></i> <?php echo $nama_kelas_display; ?></span>
                <i class="fas fa-moon theme-toggle" style="cursor: pointer; font-size: 1.2rem; color: var(--text-secondary);"></i>
                <div style="position: relative; display: flex; align-items: center;">
                    <i class="fas fa-bell notif-toggle" style="cursor: pointer; font-size: 1.2rem; color: var(--text-secondary);"></i>
                    <div class="notif-dropdown" style="display: none; position: absolute; right: -10px; top: 35px; background: var(--surface-color); border: 1px solid var(--border-color); border-radius: 8px; width: 280px; padding: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.2); z-index: 1000;">
                        <h4 style="font-size: 0.95rem; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--border-color); color: var(--text-primary);">Notifikasi</h4>
                        <div style="font-size: 0.85rem; color: var(--text-secondary); text-align: center; padding: 10px 0;">Belum ada pemberitahuan baru.</div>
                    </div>
                </div>
                <?php echo get_avatar_html($nama, $_SESSION['foto_profil'] ?? null, 'width: 32px; height: 32px; font-size: 0.8rem; background-color: var(--primary-color);'); ?>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <div class="page-header">
                <h1 class="page-title">Dashboard</h1>
                <p class="page-subtitle">Selamat datang kembali, <?php echo htmlspecialchars($nama); ?>. Berikut adalah mata pelajaran Anda.</p>
            </div>

            <?php echo $pesan_absen; ?>

            <?php 
            $hari_ini = date('Y-m-d');
            $cek_absen_harian = $conn->query("SELECT * FROM absensi WHERE user_id=$user_id AND tanggal='$hari_ini' AND kelas_mapel_id IS NULL");
            if ($cek_absen_harian->num_rows == 0): 
            ?>
            <div class="panel" style="margin-bottom: 24px;">
                <div class="panel-header">
                    <h2 class="panel-title"><i class="fas fa-camera"></i> Verifikasi Kehadiran Wajah</h2>
                </div>
                <div style="text-align: center; padding: 20px;">
                    <?php if(empty($face_descriptor_json)): ?>
                        <div style="background-color: #fee2e2; color: #ef4444; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                            <strong>Verifikasi Wajah Dibutuhkan!</strong><br>
                            Maaf, sistem absensi membutuhkan verifikasi wajah dan Anda belum mendaftarkannya.<br><br>
                            <a href="daftar_wajah.php" class="btn btn-primary" style="display: inline-block; text-decoration: none;"><i class="fas fa-camera"></i> Daftarkan Wajah Anda Sekarang</a>
                        </div>
                    <?php else: ?>
                        <script>
                            window.userFaceDescriptor = <?php echo $face_descriptor_json; ?>;
                        </script>
                        <p id="faceStatus" style="margin-bottom: 15px; font-weight: 500; color: var(--text-secondary);">Memuat...</p>
                        <div id="videoContainer" style="position: relative; display: inline-block; margin-bottom: 15px; overflow: hidden; border-radius: 8px;">
                            <video id="videoElement" width="320" height="240" autoplay muted style="display: none; border-radius: 8px; border: 2px solid var(--border-color); object-fit: cover;"></video>
                            <div class="face-guide-overlay" id="faceGuide" style="display: none;"></div>
                        </div>
                        <br>
                        <button id="btnStartCamera" class="btn btn-primary" disabled><i class="fas fa-video"></i> Mulai Kamera Verifikasi</button>
                        <form id="formAbsensiWajah" method="POST" style="display: none;">
                            <input type="hidden" name="status_absen" value="Hadir">
                            <input type="hidden" name="checkin" value="1">
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if($kelas_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #fbbf24; margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Anda Belum Masuk Kelas</h3>
                    <p style="color: var(--text-secondary);">Silakan hubungi administrator atau guru Anda untuk dimasukkan ke dalam kelas agar dapat mengakses materi dan tugas.</p>
                </div>
            <?php else: ?>

                <!-- Mata Pelajaran Grid -->
                <h2 style="font-size: 1.25rem; margin-bottom: 15px; color: var(--text-primary);">Mata Pelajaran Saya</h2>
                <?php if(empty($mapel_list)): ?>
                    <p style="color: var(--text-secondary); margin-bottom: 30px;">Belum ada mata pelajaran yang dijadwalkan untuk kelas ini.</p>
                <?php else: ?>
                    <div class="dashboard-grid">
                        <?php foreach($mapel_list as $mapel): ?>
                            <div class="mapel-card">
                                <div class="mapel-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div class="mapel-title"><?php echo htmlspecialchars($mapel['nama_pelajaran']); ?></div>
                                <div class="mapel-guru"><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($mapel['guru_nama']); ?></div>
                                <div style="margin-top: 24px; display: flex; gap: 12px;">
                                    <a href="materi_murid.php?kelas_mapel_id=<?php echo $mapel['kelas_mapel_id']; ?>" class="btn btn-primary" style="flex: 1; padding: 8px; font-size: 0.85rem;">Materi</a>
                                    <a href="tugas_murid.php?kelas_mapel_id=<?php echo $mapel['kelas_mapel_id']; ?>" class="btn btn-outline" style="flex: 1; padding: 8px; font-size: 0.85rem;">Tugas</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
                    <!-- Materi Terbaru -->
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="panel-title">Materi Pembelajaran Terbaru</h2>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Mata Pelajaran</th>
                                        <th>Judul Materi</th>
                                        <th>Tanggal Upload</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($materi_terbaru && $materi_terbaru->num_rows > 0): ?>
                                        <?php while($row = $materi_terbaru->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars($row['nama_pelajaran']); ?></span></td>
                                            <td><strong><?php echo htmlspecialchars($row['judul']); ?></strong></td>
                                            <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="3" style="text-align: center; padding: 20px; color: var(--text-secondary);">Belum ada materi terbaru.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tugas Singkat -->
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="panel-title">Tugas & Deadline</h2>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php if($tugas_list && $tugas_list->num_rows > 0): ?>
                                <?php while($t = $tugas_list->fetch_assoc()): ?>
                                <div style="border: 1px solid var(--border-color); border-radius: 8px; padding: 12px; display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 40px; height: 40px; background-color: #fee2e2; color: #ef4444; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 600; font-size: 0.9rem;"><?php echo htmlspecialchars($t['judul']); ?></div>
                                        <div style="font-size: 0.75rem; color: var(--primary-color); margin-bottom: 3px;"><?php echo htmlspecialchars($t['nama_pelajaran']); ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-secondary);"><i class="far fa-clock"></i> <?php echo date('d M, H:i', strtotime($t['deadline'])); ?></div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="text-align: center; color: var(--text-secondary); font-size: 0.9rem; padding: 20px 0;">Tidak ada tugas yang mendekati deadline.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
    <script src="assets/js/face-auth.js?v=<?= time(); ?>"></script>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
