<?php
session_start();
require_once 'includes/db.php';

// Cek apakah sudah login dan role adalah admin/guru
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$role = $_SESSION['role'];

$query_user = $conn->query("SELECT face_descriptor FROM users WHERE id=$user_id");
$row_user = $query_user->fetch_assoc();
$face_descriptor_json = $row_user['face_descriptor'];

// Handle Check-in Guru
$pesan_absen = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['checkin_guru']) && $role == 'guru') {
    $hari_ini = date('Y-m-d');
    $cek = $conn->query("SELECT id FROM absensi WHERE user_id=$user_id AND tanggal='$hari_ini' AND kelas_mapel_id IS NULL");
    if ($cek->num_rows == 0) {
        $conn->query("INSERT INTO absensi (user_id, kelas_mapel_id, tanggal, status) VALUES ($user_id, NULL, '$hari_ini', 'Hadir')");
        $pesan_absen = "<div class='badge badge-success' style='margin-bottom: 15px; display:inline-block;'>Berhasil merekam kehadiran untuk hari ini!</div>";
    }
}

// Mengambil Data Statistik Guru
$role = $_SESSION['role'];

if ($role == 'admin') {
    $total_murid = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='murid'")->fetch_assoc()['c'];
    $total_guru = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='guru'")->fetch_assoc()['c'];
    $total_materi = $conn->query("SELECT COUNT(*) as c FROM materi")->fetch_assoc()['c'];
    $total_tugas = $conn->query("SELECT COUNT(*) as c FROM tugas")->fetch_assoc()['c'];
    
    $hari_ini = date('Y-m-d');
    $hadir_hari_ini = $conn->query("SELECT COUNT(*) as c FROM absensi WHERE tanggal='$hari_ini' AND status='Hadir'")->fetch_assoc()['c'];
    $absensi_terbaru = $conn->query("SELECT a.*, u.nama, u.nip_nis FROM absensi a JOIN users u ON a.user_id = u.id WHERE a.tanggal='$hari_ini' ORDER BY a.waktu_absen DESC LIMIT 5");
} else {
    $total_murid = $conn->query("SELECT COUNT(DISTINCT u.id) as c FROM users u JOIN kelas_mapel km ON u.kelas_id = km.kelas_id WHERE km.guru_id = $user_id AND u.role='murid'")->fetch_assoc()['c'];
    $total_materi = $conn->query("SELECT COUNT(*) as c FROM materi WHERE guru_id = $user_id")->fetch_assoc()['c'];
    $total_tugas = $conn->query("SELECT COUNT(*) as c FROM tugas WHERE guru_id = $user_id")->fetch_assoc()['c'];
    
    $hari_ini = date('Y-m-d');
    $hadir_hari_ini = $conn->query("SELECT COUNT(*) as c FROM absensi a JOIN kelas_mapel km ON a.kelas_mapel_id = km.id WHERE km.guru_id = $user_id AND a.tanggal='$hari_ini' AND a.status='Hadir'")->fetch_assoc()['c'];
    $absensi_terbaru = $conn->query("SELECT a.*, u.nama, u.nip_nis FROM absensi a JOIN users u ON a.user_id = u.id JOIN kelas_mapel km ON a.kelas_mapel_id = km.id WHERE km.guru_id = $user_id AND a.tanggal='$hari_ini' ORDER BY a.waktu_absen DESC LIMIT 5");
}

// Menghitung persentase kehadiran hari ini
$persentase_kehadiran = $total_murid > 0 ? round(($hadir_hari_ini / $total_murid) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - Red Prison</title>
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
                <input type="text" placeholder="Cari murid atau data...">
            </div>
            <div class="topbar-actions">
                <?php if ($role == 'guru'): ?>
                <a href="tugas_guru.php" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem; text-decoration: none;"><i class="fas fa-plus"></i> Tugas Baru</a>
                <?php endif; ?>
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
                <h1 class="page-title">Dashboard <?php echo ucfirst($role); ?></h1>
                <p class="page-subtitle">Selamat datang, <?php echo ucfirst($role) . ' ' . htmlspecialchars($nama); ?>. Berikut ringkasan aktivitas hari ini.</p>
            </div>
            
            <?php echo $pesan_absen; ?>

            <?php if ($role == 'guru'): ?>
                <?php
                $hari_ini = date('Y-m-d');
                $cek_absen_guru = $conn->query("SELECT waktu_absen FROM absensi WHERE user_id=$user_id AND tanggal='$hari_ini' AND kelas_mapel_id IS NULL");
                $sudah_absen = $cek_absen_guru->num_rows > 0;
                ?>
                <div class="panel" style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; padding: 20px;">
                    <div>
                        <h3 style="margin: 0; color: var(--text-primary);"><i class="fas fa-fingerprint" style="color: var(--primary-color);"></i> Kehadiran Harian Staf</h3>
                        <p style="margin: 5px 0 0 0; color: var(--text-secondary); font-size: 0.9rem;">Jangan lupa mencatat kehadiran Anda saat tiba di sekolah.</p>
                    </div>
                    <div>
                        <?php if ($sudah_absen): ?>
                            <div class="badge badge-success" style="font-size: 1rem; padding: 10px 20px;"><i class="fas fa-check-circle"></i> Sudah Absen (<?php echo date('H:i', strtotime($cek_absen_guru->fetch_assoc()['waktu_absen'])); ?>)</div>
                        <?php else: ?>
                            <button id="btnStartCamera" class="btn btn-primary" style="font-size: 1rem; padding: 10px 20px;" disabled><i class="fas fa-video"></i> Mulai Kamera Verifikasi</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (!$sudah_absen): ?>
                <div id="videoPanel" class="panel" style="margin-bottom: 24px; text-align: center; padding: 20px;">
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
                        <form id="formAbsensiWajah" method="POST" style="display: none;">
                            <input type="hidden" name="checkin_guru" value="1">
                        </form>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Stats Grid -->
            <div class="dashboard-grid">
                <a href="murid_list.php" style="text-decoration: none; color: inherit; display: block;">
                    <div class="stat-card" style="height: 100%;">
                        <div class="stat-header">
                            <span class="stat-title">Total Murid</span>
                            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $total_murid; ?></div>
                        <div class="stat-trend trend-up"><i class="fas fa-arrow-up"></i> Siswa aktif</div>
                    </div>
                </a>
                
                <a href="absensi_guru.php" style="text-decoration: none; color: inherit; display: block;">
                    <div class="stat-card" style="height: 100%;">
                        <div class="stat-header">
                            <span class="stat-title">Kehadiran Hari Ini</span>
                            <div class="stat-icon teal"><i class="fas fa-user-check"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $persentase_kehadiran; ?>%</div>
                        <div class="stat-trend trend-up"><i class="fas fa-chart-line"></i> <?php echo $hadir_hari_ini; ?> dari <?php echo $total_murid; ?> hadir</div>
                    </div>
                </a>
                
                <?php if ($role == 'admin'): ?>
                <a href="guru_list.php" style="text-decoration: none; color: inherit; display: block;">
                    <div class="stat-card" style="height: 100%;">
                        <div class="stat-header">
                            <span class="stat-title">Total Guru</span>
                            <div class="stat-icon purple" style="background-color: #f3e8ff; color: #9333ea;"><i class="fas fa-chalkboard-teacher"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $total_guru; ?></div>
                        <div class="stat-trend trend-up"><i class="fas fa-user-tie"></i> Pengajar aktif</div>
                    </div>
                </a>
                <?php endif; ?>
                
                <a href="materi_guru.php" style="text-decoration: none; color: inherit; display: block;">
                    <div class="stat-card" style="height: 100%;">
                        <div class="stat-header">
                            <span class="stat-title">Total Materi</span>
                            <div class="stat-icon orange"><i class="fas fa-book"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $total_materi; ?></div>
                        <div class="stat-trend"><i class="fas fa-folder-open" style="color: var(--secondary-color);"></i> Modul diunggah</div>
                    </div>
                </a>
                
                <a href="tugas_guru.php" style="text-decoration: none; color: inherit; display: block;">
                    <div class="stat-card" style="height: 100%;">
                        <div class="stat-header">
                            <span class="stat-title">Tugas Aktif</span>
                            <div class="stat-icon yellow"><i class="fas fa-tasks"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $total_tugas; ?></div>
                        <div class="stat-trend"><i class="fas fa-clock" style="color: #f59e0b;"></i> Perlu dinilai</div>
                    </div>
                </a>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
                <!-- Absensi Terbaru -->
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Log Kehadiran Terbaru (Hari Ini)</h2>
                        <a href="absensi_guru.php" class="btn btn-dark" style="font-size: 0.8rem; padding: 6px 12px;">Lihat Rekap Penuh</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th>NIS</th>
                                    <th>Waktu Absen</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($absensi_terbaru->num_rows > 0): ?>
                                    <?php while($row = $absensi_terbaru->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <div class="user-avatar" style="width: 30px; height: 30px; font-size: 0.7rem;"><?php echo substr($row['nama'], 0, 1); ?></div>
                                                <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['nip_nis']); ?></td>
                                        <td><?php echo date('H:i', strtotime($row['waktu_absen'])); ?></td>
                                        <td>
                                            <?php if($row['status'] == 'Hadir'): ?>
                                                <span class="badge badge-success">Hadir</span>
                                            <?php elseif($row['status'] == 'Sakit'): ?>
                                                <span class="badge badge-warning">Sakit</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger"><?php echo $row['status']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" style="text-align: center;">Belum ada siswa yang absen hari ini</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Akses Cepat -->
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Aksi Cepat</h2>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <a href="materi_guru.php" class="btn" style="background-color: var(--bg-color); border: 1px solid var(--border-color); color: var(--text-primary); justify-content: flex-start;">
                            <div class="stat-icon blue" style="width: 32px; height: 32px; font-size: 0.9rem; margin-right: 10px;"><i class="fas fa-upload"></i></div>
                            Unggah Materi Baru
                        </a>
                        <a href="tugas_guru.php" class="btn" style="background-color: var(--bg-color); border: 1px solid var(--border-color); color: var(--text-primary); justify-content: flex-start;">
                            <div class="stat-icon orange" style="width: 32px; height: 32px; font-size: 0.9rem; margin-right: 10px;"><i class="fas fa-plus"></i></div>
                            Buat Tugas Baru
                        </a>
                        <a href="absensi_guru.php" class="btn" style="background-color: var(--bg-color); border: 1px solid var(--border-color); color: var(--text-primary); justify-content: flex-start;">
                            <div class="stat-icon teal" style="width: 32px; height: 32px; font-size: 0.9rem; margin-right: 10px;"><i class="fas fa-print"></i></div>
                            Cetak Laporan Absensi
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
    <script src="assets/js/face-auth.js?v=<?= time(); ?>"></script>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
