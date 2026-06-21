<?php
session_start();
require_once 'includes/db.php';

// Cek apakah sudah login dan role adalah admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$nama = $_SESSION['nama'];

// Filter
$filter_tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Query data absensi staf
$query = "SELECT a.*, u.nama as guru_nama, u.nip_nis 
          FROM absensi a 
          JOIN users u ON a.user_id = u.id 
          WHERE u.role = 'guru' AND a.kelas_mapel_id IS NULL AND a.tanggal = '$filter_tanggal' 
          ORDER BY a.waktu_absen DESC";
$result = $conn->query($query);

// Menghitung statistik absensi
$stat_hadir = $conn->query("SELECT COUNT(*) as c FROM absensi a JOIN users u ON a.user_id=u.id WHERE u.role='guru' AND a.kelas_mapel_id IS NULL AND a.tanggal='$filter_tanggal' AND a.status='Hadir'")->fetch_assoc()['c'];
$stat_sakit = $conn->query("SELECT COUNT(*) as c FROM absensi a JOIN users u ON a.user_id=u.id WHERE u.role='guru' AND a.kelas_mapel_id IS NULL AND a.tanggal='$filter_tanggal' AND a.status='Sakit'")->fetch_assoc()['c'];
$stat_izin = $conn->query("SELECT COUNT(*) as c FROM absensi a JOIN users u ON a.user_id=u.id WHERE u.role='guru' AND a.kelas_mapel_id IS NULL AND a.tanggal='$filter_tanggal' AND a.status='Izin'")->fetch_assoc()['c'];
$stat_alpa = $conn->query("SELECT COUNT(*) as c FROM absensi a JOIN users u ON a.user_id=u.id WHERE u.role='guru' AND a.kelas_mapel_id IS NULL AND a.tanggal='$filter_tanggal' AND a.status='Alpa'")->fetch_assoc()['c'];

$total_guru = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='guru'")->fetch_assoc()['c'];
$belum_absen = $total_guru - ($stat_hadir + $stat_sakit + $stat_izin + $stat_alpa);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Staf - Red Prison</title>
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
                <input type="text" placeholder="Cari data...">
            </div>
            <div class="topbar-actions">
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
            <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 class="page-title">Rekap Absensi Staf / Guru</h1>
                    <p class="page-subtitle">Melihat kehadiran harian seluruh guru di sekolah.</p>
                </div>
                <div>
                    <form id="filterForm" method="GET" style="display: flex; gap: 10px; align-items: center;">
                        <input type="date" name="tanggal" value="<?php echo $filter_tanggal; ?>" class="form-control" onchange="document.getElementById('filterForm').submit()">
                    </form>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Hadir</span>
                        <div class="stat-icon teal"><i class="fas fa-user-check"></i></div>
                    </div>
                    <div class="stat-value"><?php echo $stat_hadir; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Sakit / Izin</span>
                        <div class="stat-icon yellow"><i class="fas fa-briefcase-medical"></i></div>
                    </div>
                    <div class="stat-value"><?php echo $stat_sakit + $stat_izin; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Alpa</span>
                        <div class="stat-icon red" style="background-color: #fee2e2; color: #ef4444;"><i class="fas fa-user-times"></i></div>
                    </div>
                    <div class="stat-value"><?php echo $stat_alpa; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Belum Absen</span>
                        <div class="stat-icon gray" style="background-color: #e5e7eb; color: #6b7280;"><i class="fas fa-user-clock"></i></div>
                    </div>
                    <div class="stat-value"><?php echo max(0, $belum_absen); ?></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Data Kehadiran Guru</h2>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Guru</th>
                                <th>NIP</th>
                                <th>Waktu Absen</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($result && $result->num_rows > 0): ?>
                                <?php $no = 1; while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div class="user-avatar" style="width: 30px; height: 30px; font-size: 0.7rem;"><?php echo substr($row['guru_nama'], 0, 1); ?></div>
                                            <strong><?php echo htmlspecialchars($row['guru_nama']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['nip_nis']); ?></td>
                                    <td><?php echo date('H:i:s', strtotime($row['waktu_absen'])); ?></td>
                                    <td>
                                        <?php if($row['status'] == 'Hadir'): ?>
                                            <span class="badge badge-success">Hadir</span>
                                        <?php elseif($row['status'] == 'Sakit'): ?>
                                            <span class="badge badge-warning">Sakit</span>
                                        <?php elseif($row['status'] == 'Izin'): ?>
                                            <span class="badge badge-primary" style="background-color: #dbeafe; color: #1d4ed8;">Izin</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Alpa</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">
                                        Tidak ada data absensi guru untuk tanggal ini.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
