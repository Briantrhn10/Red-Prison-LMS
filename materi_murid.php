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

$active_km_id = isset($_GET['kelas_mapel_id']) ? (int)$_GET['kelas_mapel_id'] : 0;

// Dapatkan daftar mapel untuk dropdown filter
$mapel_list = [];
if ($kelas_id > 0) {
    $m_query = $conn->query("
        SELECT km.id as kelas_mapel_id, m.nama_pelajaran
        FROM kelas_mapel km
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        WHERE km.kelas_id = $kelas_id
        ORDER BY m.nama_pelajaran ASC
    ");
    while($r = $m_query->fetch_assoc()) {
        $mapel_list[] = $r;
    }
}

// Mengambil Data Materi
$materi_list = null;
if ($kelas_id > 0) {
    $sql_materi = "
        SELECT m.*, u.nama as guru_nama, mp.nama_pelajaran 
        FROM materi m 
        JOIN users u ON m.guru_id = u.id 
        JOIN kelas_mapel km ON m.kelas_mapel_id = km.id
        JOIN mata_pelajaran mp ON km.mapel_id = mp.id
        WHERE km.kelas_id = $kelas_id
    ";
    
    if ($active_km_id > 0) {
        $sql_materi .= " AND km.id = $active_km_id";
    }
    
    $sql_materi .= " ORDER BY m.created_at DESC";
    $materi_list = $conn->query($sql_materi);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materi Pelajaran - Red Prison</title>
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
                <input type="text" placeholder="Cari materi...">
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
                    <h1 class="page-title">Materi Pelajaran</h1>
                    <p class="page-subtitle">Akses dan pelajari modul yang telah diunggah oleh guru Anda.</p>
                </div>
                <?php if($kelas_id > 0): ?>
                <div>
                    <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                        <select name="kelas_mapel_id" class="form-control" onchange="this.form.submit()" style="min-width: 250px;">
                            <option value="">-- Semua Mata Pelajaran --</option>
                            <?php foreach($mapel_list as $m): ?>
                                <option value="<?php echo $m['kelas_mapel_id']; ?>" <?php echo $active_km_id == $m['kelas_mapel_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($m['nama_pelajaran']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <?php if($kelas_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #fbbf24; margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Anda Belum Masuk Kelas</h3>
                    <p style="color: var(--text-secondary);">Anda harus dimasukkan ke dalam kelas terlebih dahulu untuk melihat materi pelajaran.</p>
                </div>
            <?php else: ?>
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Daftar Materi</h2>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mata Pelajaran</th>
                                    <th>Materi</th>
                                    <th>Guru</th>
                                    <th>Tanggal Upload</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($materi_list && $materi_list->num_rows > 0): ?>
                                    <?php while($row = $materi_list->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['nama_pelajaran']); ?></span></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['judul']); ?></strong>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 5px;">
                                                <?php echo nl2br(htmlspecialchars($row['deskripsi'])); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div class="user-avatar" style="width: 24px; height: 24px; font-size: 0.6rem;"><?php echo substr($row['guru_nama'], 0, 1); ?></div>
                                                <span><?php echo htmlspecialchars($row['guru_nama']); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <?php if(!empty($row['file_path'])): ?>
                                                <a href="<?php echo $row['file_path']; ?>" target="_blank" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem;"><i class="fas fa-download"></i> Unduh</a>
                                            <?php else: ?>
                                                <span style="color: var(--text-secondary); font-size: 0.8rem;">Tidak ada file</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px;">Belum ada materi yang tersedia.</td>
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
