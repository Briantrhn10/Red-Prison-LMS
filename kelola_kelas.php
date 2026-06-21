<?php
session_start();
require_once 'includes/db.php';

// Hanya admin/guru yang bisa akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$role = $_SESSION['role'];
$pesan = '';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_kelas'])) {
        $tingkat = $conn->real_escape_string($_POST['tingkat']);
        $nama_kelas = $conn->real_escape_string($_POST['nama_kelas']);
        if ($conn->query("INSERT INTO kelas (tingkat, nama_kelas) VALUES ('$tingkat', '$nama_kelas')")) {
            $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Kelas berhasil ditambahkan!</div>";
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal: " . $conn->error . "</div>";
        }
    } elseif (isset($_POST['hapus_kelas'])) {
        $id = (int)$_POST['kelas_id'];
        if ($conn->query("DELETE FROM kelas WHERE id=$id")) {
            $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Kelas berhasil dihapus!</div>";
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal menghapus: pastikan tidak ada siswa yang terikat pada kelas ini, atau data berelasi akan ikut terhapus.</div>";
        }
    } elseif (isset($_POST['tambah_mapel'])) {
        $nama_pelajaran = $conn->real_escape_string($_POST['nama_pelajaran']);
        $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
        if ($conn->query("INSERT INTO mata_pelajaran (nama_pelajaran, deskripsi) VALUES ('$nama_pelajaran', '$deskripsi')")) {
            $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Mata Pelajaran berhasil ditambahkan!</div>";
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal: " . $conn->error . "</div>";
        }
    } elseif (isset($_POST['hapus_mapel'])) {
        $id = (int)$_POST['mapel_id'];
        if ($conn->query("DELETE FROM mata_pelajaran WHERE id=$id")) {
            $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Mata Pelajaran berhasil dihapus!</div>";
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal menghapus!</div>";
        }
    }
}

// Ambil data
$kelas_query = $conn->query("SELECT * FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
$mapel_query = $conn->query("SELECT * FROM mata_pelajaran ORDER BY nama_pelajaran ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kelas & Mapel - Red Prison</title>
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
                <input type="text" placeholder="Cari...">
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
            <div class="page-header">
                <h1 class="page-title">Kelola Kelas & Mata Pelajaran</h1>
                <p class="page-subtitle">Atur daftar kelas (Ruangan) dan daftar Mata Pelajaran secara global.</p>
            </div>

            <?php echo $pesan; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                <!-- Panel Kelas -->
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Daftar Kelas</h2>
                    </div>
                    
                    <form method="POST" style="display: flex; gap: 10px; margin-bottom: 20px;">
                        <input type="text" name="tingkat" class="form-control" placeholder="Tingkat (ex: 10)" required style="width: 120px;">
                        <input type="text" name="nama_kelas" class="form-control" placeholder="Nama Kelas (ex: MIPA 1)" required>
                        <button type="submit" name="tambah_kelas" class="btn btn-primary"><i class="fas fa-plus"></i></button>
                    </form>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Kelas</th>
                                    <th width="80">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($kelas_query->num_rows > 0): ?>
                                    <?php while($row = $kelas_query->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div style="font-weight: 600;">Kelas <?php echo htmlspecialchars($row['tingkat']); ?> - <?php echo htmlspecialchars($row['nama_kelas']); ?></div>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus kelas ini? Siswa dan data akan terpengaruh!');">
                                                    <input type="hidden" name="kelas_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="hapus_kelas" class="btn" style="padding: 5px 8px; color: #ef4444; background: transparent;"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="2" style="text-align: center;">Belum ada kelas.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Panel Mapel -->
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Daftar Mata Pelajaran</h2>
                    </div>
                    
                    <form method="POST" style="margin-bottom: 20px;">
                        <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                            <input type="text" name="nama_pelajaran" class="form-control" placeholder="Nama Mapel (ex: Matematika)" required>
                            <button type="submit" name="tambah_mapel" class="btn btn-primary"><i class="fas fa-plus"></i></button>
                        </div>
                        <input type="text" name="deskripsi" class="form-control" placeholder="Deskripsi singkat (Opsional)">
                    </form>
                    
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mata Pelajaran</th>
                                    <th width="80">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($mapel_query->num_rows > 0): ?>
                                    <?php while($row = $mapel_query->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div style="font-weight: 600;"><?php echo htmlspecialchars($row['nama_pelajaran']); ?></div>
                                                <div style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($row['deskripsi']); ?></div>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus mata pelajaran ini?');">
                                                    <input type="hidden" name="mapel_id" value="<?php echo $row['id']; ?>">
                                                    <button type="submit" name="hapus_mapel" class="btn" style="padding: 5px 8px; color: #ef4444; background: transparent;"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="2" style="text-align: center;">Belum ada mata pelajaran.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
