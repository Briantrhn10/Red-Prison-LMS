<?php
session_start();
require_once 'includes/db.php';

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
    if (isset($_POST['tambah_jadwal'])) {
        $kelas_id = (int)$_POST['kelas_id'];
        $mapel_id = (int)$_POST['mapel_id'];
        $guru_id = (int)$_POST['guru_id'];
        
        // Cek duplikasi (kelas_id, mapel_id)
        $cek = $conn->query("SELECT id FROM kelas_mapel WHERE kelas_id=$kelas_id AND mapel_id=$mapel_id");
        if ($cek->num_rows > 0) {
            $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal: Mata pelajaran ini sudah dijadwalkan di kelas tersebut!</div>";
        } else {
            if ($conn->query("INSERT INTO kelas_mapel (kelas_id, mapel_id, guru_id) VALUES ($kelas_id, $mapel_id, $guru_id)")) {
                $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Jadwal pelajaran berhasil ditambahkan!</div>";
            } else {
                $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal: " . $conn->error . "</div>";
            }
        }
    } elseif (isset($_POST['hapus_jadwal'])) {
        $id = (int)$_POST['jadwal_id'];
        if ($conn->query("DELETE FROM kelas_mapel WHERE id=$id")) {
            $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Jadwal pelajaran berhasil dihapus! Data terkait (materi/tugas) ikut terhapus.</div>";
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal menghapus!</div>";
        }
    }
}

// Ambil data untuk form
$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
$mapel_list = $conn->query("SELECT * FROM mata_pelajaran ORDER BY nama_pelajaran ASC");
$guru_list = $conn->query("SELECT id, nama FROM users WHERE role='admin' ORDER BY nama ASC");

// Ambil data jadwal yang sudah ada
$jadwal_query = $conn->query("
    SELECT km.id, k.tingkat, k.nama_kelas, m.nama_pelajaran, u.nama as nama_guru
    FROM kelas_mapel km
    JOIN kelas k ON km.kelas_id = k.id
    JOIN mata_pelajaran m ON km.mapel_id = m.id
    JOIN users u ON km.guru_id = u.id
    ORDER BY k.tingkat ASC, k.nama_kelas ASC, m.nama_pelajaran ASC
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Pelajaran - Red Prison</title>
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
                <input type="text" placeholder="Cari jadwal...">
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
                <h1 class="page-title">Jadwal / Pengajar Kelas</h1>
                <p class="page-subtitle">Tentukan Guru mana yang mengajar Mata Pelajaran apa di Kelas tertentu.</p>
            </div>

            <?php echo $pesan; ?>

            <div class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Tambah Jadwal Baru</h2>
                </div>
                <form method="POST" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Kelas</label>
                        <select name="kelas_id" class="form-control" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php 
                            $kelas_list->data_seek(0);
                            while($k = $kelas_list->fetch_assoc()): ?>
                                <option value="<?= $k['id'] ?>">Kelas <?= htmlspecialchars($k['tingkat'] . ' - ' . $k['nama_kelas']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Mata Pelajaran</label>
                        <select name="mapel_id" class="form-control" required>
                            <option value="">-- Pilih Mapel --</option>
                            <?php 
                            $mapel_list->data_seek(0);
                            while($m = $mapel_list->fetch_assoc()): ?>
                                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama_pelajaran']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Guru Pengajar</label>
                        <select name="guru_id" class="form-control" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php 
                            $guru_list->data_seek(0);
                            while($g = $guru_list->fetch_assoc()): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nama']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" name="tambah_jadwal" class="btn btn-primary" style="height: 42px;"><i class="fas fa-plus"></i> Tambah</button>
                </form>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Daftar Jadwal Mengajar</h2>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Guru Pengajar</th>
                                <th width="80">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($jadwal_query->num_rows > 0): ?>
                                <?php while($row = $jadwal_query->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600;">Kelas <?php echo htmlspecialchars($row['tingkat']); ?></div>
                                            <div style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($row['nama_kelas']); ?></div>
                                        </td>
                                        <td>
                                            <div style="font-weight: 600; color: var(--primary-color);"><?php echo htmlspecialchars($row['nama_pelajaran']); ?></div>
                                        </td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <div class="user-avatar" style="width: 28px; height: 28px; font-size: 0.7rem; background-color: var(--secondary-color);"><?php echo substr($row['nama_guru'], 0, 1); ?></div>
                                                <span><?php echo htmlspecialchars($row['nama_guru']); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus jadwal ini? Materi dan Tugas terkait akan dihapus secara permanen!');">
                                                <input type="hidden" name="jadwal_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="hapus_jadwal" class="btn" style="padding: 5px 8px; color: #ef4444; background: transparent;"><i class="fas fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center;">Belum ada jadwal yang diatur.</td></tr>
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
