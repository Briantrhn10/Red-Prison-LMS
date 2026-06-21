<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];

$role = $_SESSION['role'];

// Ambil daftar kelas
if ($role == 'admin') {
    $jadwal_query = $conn->query("
        SELECT km.id as kelas_mapel_id, k.tingkat, k.nama_kelas, m.nama_pelajaran, u.nama as nama_guru
        FROM kelas_mapel km
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        JOIN users u ON km.guru_id = u.id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, m.nama_pelajaran ASC
    ");
} else {
    $jadwal_query = $conn->query("
        SELECT km.id as kelas_mapel_id, k.tingkat, k.nama_kelas, m.nama_pelajaran 
        FROM kelas_mapel km
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        WHERE km.guru_id = $user_id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, m.nama_pelajaran ASC
    ");
}

// Filter
$filter_tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');
$active_km_id = isset($_GET['kelas_mapel_id']) ? (int)$_GET['kelas_mapel_id'] : 0;

$result = null;
$stat_hadir = 0;
$stat_sakit = 0;
$stat_izin = 0;
$stat_alpa = 0;

if ($active_km_id > 0) {
    // Query data absensi
    $query = "SELECT a.*, u.nama as murid_nama, u.nip_nis 
              FROM absensi a 
              JOIN users u ON a.user_id = u.id 
              WHERE a.kelas_mapel_id = $active_km_id AND a.tanggal = '$filter_tanggal' 
              ORDER BY a.waktu_absen DESC";
    $result = $conn->query($query);

    // Menghitung statistik absensi
    $stat_hadir = $conn->query("SELECT COUNT(*) as c FROM absensi WHERE kelas_mapel_id=$active_km_id AND tanggal='$filter_tanggal' AND status='Hadir'")->fetch_assoc()['c'];
    $stat_sakit = $conn->query("SELECT COUNT(*) as c FROM absensi WHERE kelas_mapel_id=$active_km_id AND tanggal='$filter_tanggal' AND status='Sakit'")->fetch_assoc()['c'];
    $stat_izin = $conn->query("SELECT COUNT(*) as c FROM absensi WHERE kelas_mapel_id=$active_km_id AND tanggal='$filter_tanggal' AND status='Izin'")->fetch_assoc()['c'];
    $stat_alpa = $conn->query("SELECT COUNT(*) as c FROM absensi WHERE kelas_mapel_id=$active_km_id AND tanggal='$filter_tanggal' AND status='Alpa'")->fetch_assoc()['c'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi - Red Prison</title>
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
                    <h1 class="page-title">Rekapitulasi Absensi</h1>
                    <p class="page-subtitle">Melihat dan memonitor data kehadiran murid berdasarkan kelas.</p>
                </div>
                <div>
                    <form id="filterForm" method="GET" style="display: flex; gap: 10px; align-items: center;">
                        <input type="date" name="tanggal" value="<?php echo $filter_tanggal; ?>" class="form-control" onchange="document.getElementById('filterForm').submit()">
                        <select name="kelas_mapel_id" class="form-control" onchange="document.getElementById('filterForm').submit()" style="min-width: 250px;">
                            <option value="">-- Pilih Kelas & Mapel --</option>
                            <?php 
                            $jadwal_query->data_seek(0);
                            while($j = $jadwal_query->fetch_assoc()): ?>
                                <option value="<?php echo $j['kelas_mapel_id']; ?>" <?php echo $active_km_id == $j['kelas_mapel_id'] ? 'selected' : ''; ?>>
                                    Kelas <?php echo htmlspecialchars($j['tingkat'] . ' ' . $j['nama_kelas']); ?> - <?php echo htmlspecialchars($j['nama_pelajaran']); ?> <?php echo $role == 'admin' ? '('.htmlspecialchars($j['nama_guru']).')' : ''; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>
            </div>

            <?php if($active_km_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-user-check" style="font-size: 3rem; color: var(--text-secondary); margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Pilih Kelas Terlebih Dahulu</h3>
                    <p style="color: var(--text-secondary);">Gunakan menu dropdown di pojok kanan atas untuk memilih kelas dan melihat rekap absensi.</p>
                </div>
            <?php else: ?>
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
                            <span class="stat-title">Sakit</span>
                            <div class="stat-icon yellow"><i class="fas fa-briefcase-medical"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $stat_sakit; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-title">Izin</span>
                            <div class="stat-icon blue"><i class="fas fa-envelope-open-text"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $stat_izin; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-title">Alpa</span>
                            <div class="stat-icon red" style="background-color: #fee2e2; color: #ef4444;"><i class="fas fa-user-times"></i></div>
                        </div>
                        <div class="stat-value"><?php echo $stat_alpa; ?></div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Data Kehadiran</h2>
                    </div>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Siswa</th>
                                    <th>NIS</th>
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
                                                <div class="user-avatar" style="width: 30px; height: 30px; font-size: 0.7rem;"><?php echo substr($row['murid_nama'], 0, 1); ?></div>
                                                <strong><?php echo htmlspecialchars($row['murid_nama']); ?></strong>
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
                                            Tidak ada data absensi untuk kelas dan tanggal ini.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
