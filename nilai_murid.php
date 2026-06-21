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

// Dapatkan kelas_id murid
$query_kelas = $conn->query("SELECT kelas_id FROM users WHERE id=$user_id");
$row_kelas = $query_kelas->fetch_assoc();
$kelas_id = $row_kelas['kelas_id'] ?? 0;

$nama_kelas_display = "Belum Ada Kelas";
if ($kelas_id > 0) {
    $k = $conn->query("SELECT tingkat, nama_kelas FROM kelas WHERE id=$kelas_id")->fetch_assoc();
    if ($k) {
        $nama_kelas_display = "Kelas " . $k['tingkat'] . " " . $k['nama_kelas'];
    }
}

// Rekap Nilai per Mata Pelajaran
$rekap_nilai = [];
if ($kelas_id > 0) {
    $query = "
        SELECT mp.nama_pelajaran, 
               AVG(CASE WHEN pt.status = 'Dinilai' THEN pt.nilai ELSE NULL END) as rata_rata,
               COUNT(t.id) as total_tugas,
               SUM(CASE WHEN pt.id IS NOT NULL THEN 1 ELSE 0 END) as tugas_dikumpul,
               SUM(CASE WHEN pt.status = 'Dinilai' THEN 1 ELSE 0 END) as tugas_dinilai
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON km.mapel_id = mp.id
        LEFT JOIN tugas t ON t.kelas_mapel_id = km.id
        LEFT JOIN pengumpulan_tugas pt ON pt.tugas_id = t.id AND pt.murid_id = $user_id
        WHERE km.kelas_id = $kelas_id
        GROUP BY mp.id, mp.nama_pelajaran
        ORDER BY mp.nama_pelajaran ASC
    ";
    $result = $conn->query($query);
    while($row = $result->fetch_assoc()) {
        $rekap_nilai[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Nilai - Red Prison</title>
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
            <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 class="page-title">Rapor Nilai Siswa</h1>
                    <p class="page-subtitle">Lihat rekapitulasi nilai dan performa akademis Anda di setiap mata pelajaran.</p>
                </div>
                <button class="btn btn-primary" onclick="window.print()" style="font-size: 0.9rem; padding: 8px 16px;"><i class="fas fa-print"></i> Cetak Rapor</button>
            </div>

            <?php if($kelas_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #fbbf24; margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Anda Belum Masuk Kelas</h3>
                    <p style="color: var(--text-secondary);">Silakan hubungi administrator atau guru Anda untuk dimasukkan ke dalam kelas agar dapat melihat nilai.</p>
                </div>
            <?php else: ?>
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Rekapitulasi Nilai Tugas per Mata Pelajaran</h2>
                    </div>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mata Pelajaran</th>
                                    <th>Total Tugas</th>
                                    <th>Tugas Terkumpul</th>
                                    <th>Tugas Dinilai</th>
                                    <th>Rata-rata Nilai</th>
                                    <th>Status Kelulusan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($rekap_nilai) > 0): ?>
                                    <?php 
                                    $total_semua_nilai = 0;
                                    $jumlah_mapel_ada_nilai = 0;
                                    foreach($rekap_nilai as $r): 
                                        $avg = $r['rata_rata'] !== null ? round($r['rata_rata'], 1) : null;
                                        if ($avg !== null) {
                                            $total_semua_nilai += $avg;
                                            $jumlah_mapel_ada_nilai++;
                                        }
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($r['nama_pelajaran']); ?></strong></td>
                                        <td><?php echo $r['total_tugas']; ?></td>
                                        <td><?php echo $r['tugas_dikumpul']; ?></td>
                                        <td><?php echo $r['tugas_dinilai']; ?></td>
                                        <td>
                                            <?php if($avg !== null): ?>
                                                <span style="font-weight: bold; font-size: 1.1rem; color: <?php echo $avg >= 75 ? 'var(--secondary-color)' : '#ef4444'; ?>;">
                                                    <?php echo $avg; ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--text-secondary); font-style: italic;">Belum ada nilai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($avg !== null): ?>
                                                <?php if($avg >= 75): ?>
                                                    <span class="badge badge-success">Tuntas</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Remedial</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align: center; padding: 20px;">Belum ada mata pelajaran untuk kelas ini.</td></tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if($jumlah_mapel_ada_nilai > 0): 
                                $rata_rata_total = round($total_semua_nilai / $jumlah_mapel_ada_nilai, 1);
                            ?>
                            <tfoot>
                                <tr style="background-color: var(--bg-color); font-weight: bold;">
                                    <td colspan="4" style="text-align: right; font-size: 1.1rem;">Rata-rata Keseluruhan:</td>
                                    <td colspan="2" style="font-size: 1.2rem; color: var(--primary-color);"><?php echo $rata_rata_total; ?></td>
                                </tr>
                            </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
    <style>
        @media print {
            .sidebar, .topbar, .theme-toggle, .notif-toggle, .search-bar, button {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            body {
                background-color: white;
            }
            .panel {
                box-shadow: none;
                border: 1px solid #ccc;
            }
        }
    </style>
</body>
</html>
