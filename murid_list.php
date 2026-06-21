<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    header("Location: login.php");
    exit;
}

$nama = $_SESSION['nama'];
$pesan = '';

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if ($role == 'admin' && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_kelas'])) {
    $murid_id = (int)$_POST['murid_id'];
    $kelas_id = !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : 'NULL';
    
    if ($conn->query("UPDATE users SET kelas_id = $kelas_id WHERE id = $murid_id AND role = 'murid'")) {
        $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Kelas siswa berhasil diupdate!</div>";
    } else {
        $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal update kelas: " . $conn->error . "</div>";
    }
}

if ($role == 'admin' && isset($_GET['hapus'])) {
    $hapus_id = (int)$_GET['hapus'];
    if ($conn->query("DELETE FROM users WHERE id = $hapus_id AND role = 'murid'")) {
        $pesan = "<div class='badge badge-success' style='margin-bottom: 15px; display: inline-block;'>Siswa berhasil dihapus!</div>";
    } else {
        $pesan = "<div class='badge badge-danger' style='margin-bottom: 15px; display: inline-block;'>Gagal hapus siswa: " . $conn->error . "</div>";
    }
}

// Mengambil Data Murid beserta kelasnya
if ($role == 'admin') {
    $murid_list = $conn->query("
        SELECT u.*, k.tingkat, k.nama_kelas 
        FROM users u 
        LEFT JOIN kelas k ON u.kelas_id = k.id 
        WHERE u.role='murid' 
        ORDER BY u.nama ASC
    ");
} else {
    $murid_list = $conn->query("
        SELECT DISTINCT u.*, k.tingkat, k.nama_kelas 
        FROM users u 
        JOIN kelas k ON u.kelas_id = k.id 
        JOIN kelas_mapel km ON k.id = km.kelas_id
        WHERE u.role='murid' AND km.guru_id = $user_id
        ORDER BY u.nama ASC
    ");
}

// Mengambil daftar kelas untuk dropdown
$kelas_query = $conn->query("SELECT * FROM kelas ORDER BY tingkat ASC, nama_kelas ASC");
$kelas_options = [];
while ($row = $kelas_query->fetch_assoc()) {
    $kelas_options[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Murid - Red Prison</title>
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
                <input type="text" placeholder="Cari murid...">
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
                <h1 class="page-title">Daftar Murid & Pengaturan Kelas</h1>
                <p class="page-subtitle">Kelola seluruh siswa dan tentukan mereka berada di kelas mana.</p>
            </div>

            <?php echo $pesan; ?>

            <div class="panel">
                <div class="panel-header">
                    <h2 class="panel-title">Semua Siswa</h2>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>NIS</th>
                                <th>Kelas Saat Ini</th>
                                <?php if($role == 'admin'): ?>
                                <th>Aksi (Ubah Kelas)</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($murid_list->num_rows > 0): ?>
                                <?php $no = 1; while($row = $murid_list->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <?php echo get_avatar_html($row['nama'], $row['foto_profil'], 'width: 30px; height: 30px; font-size: 0.7rem;'); ?>
                                            <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['nip_nis']); ?></td>
                                    <td>
                                        <?php if($row['kelas_id']): ?>
                                            <span class="badge badge-success">Kelas <?php echo htmlspecialchars($row['tingkat'] . ' - ' . $row['nama_kelas']); ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Belum ada kelas</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if($role == 'admin'): ?>
                                    <td>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <form method="POST" style="display: flex; gap: 5px; margin: 0;">
                                                <input type="hidden" name="murid_id" value="<?php echo $row['id']; ?>">
                                                <select name="kelas_id" class="form-control" style="padding: 4px 8px; font-size: 0.85rem; width: 130px;">
                                                    <option value="">- Tanpa Kelas -</option>
                                                    <?php foreach($kelas_options as $k): ?>
                                                        <option value="<?php echo $k['id']; ?>" <?php echo ($row['kelas_id'] == $k['id']) ? 'selected' : ''; ?>>
                                                            Kelas <?php echo htmlspecialchars($k['tingkat'] . ' ' . $k['nama_kelas']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="update_kelas" class="btn btn-primary" style="padding: 4px 8px; font-size: 0.85rem;">Simpan</button>
                                            </form>
                                            <a href="murid_edit.php?id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-edit"></i> Edit</a>
                                            <a href="murid_list.php?hapus=<?php echo $row['id']; ?>" class="btn" style="background-color: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Yakin ingin menghapus siswa ini? Semua datanya akan ikut terhapus!');"><i class="fas fa-trash"></i> Hapus</a>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">Belum ada data murid terdaftar.</td>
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
