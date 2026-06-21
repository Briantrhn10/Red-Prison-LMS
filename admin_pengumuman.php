<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kirim_pengumuman'])) {
    $judul = $conn->real_escape_string($_POST['judul']);
    $isi = $conn->real_escape_string($_POST['isi']);
    $target = $_POST['target']; // 'semua', 'guru', 'murid'
    
    $notif_pesan = "Pengumuman: " . $judul . " - " . $isi;
    // Potong pesan jika terlalu panjang (opsional, karena varchar 255)
    if (strlen($notif_pesan) > 250) {
        $notif_pesan = substr($notif_pesan, 0, 247) . "...";
    }
    
    $link_url = "#"; // Atau halaman pengumuman spesifik jika ada
    
    // Tentukan target query
    $where_clause = "";
    if ($target == 'guru') {
        $where_clause = "WHERE role='guru' AND id != $user_id";
    } else if ($target == 'murid') {
        $where_clause = "WHERE role='murid' AND id != $user_id";
    } else {
        $where_clause = "WHERE id != $user_id"; // semua pengguna selain admin ini
    }
    
    $users_q = $conn->query("SELECT id FROM users $where_clause");
    $count = 0;
    while($u = $users_q->fetch_assoc()) {
        $u_id = $u['id'];
        $conn->query("INSERT INTO notifikasi (user_id, pesan, link_url) VALUES ($u_id, '$notif_pesan', '$link_url')");
        $count++;
    }
    
    $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Pengumuman berhasil dikirim ke $count pengguna!</div>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Broadcast Pengumuman - Red Prison</title>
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
                <h1 class="page-title">Broadcast Pengumuman Sekolah</h1>
                <p class="page-subtitle">Kirim pemberitahuan massal ke lonceng notifikasi pengguna.</p>
            </div>

            <?php echo $pesan; ?>

            <div class="panel" style="max-width: 700px;">
                <div class="panel-header" style="display: flex; gap: 15px; align-items: center;">
                    <i class="fas fa-bullhorn" style="font-size: 2rem; color: var(--primary-color);"></i>
                    <div>
                        <h2 class="panel-title">Buat Pengumuman Baru</h2>
                        <div style="font-size: 0.85rem; color: var(--text-secondary);">Notifikasi ini akan langsung masuk secara real-time ke akun target.</div>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Target Penerima</label>
                        <select name="target" class="form-control" required>
                            <option value="semua">Semua Pengguna (Guru & Murid)</option>
                            <option value="guru">Hanya Guru</option>
                            <option value="murid">Hanya Murid</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Judul Pengumuman</label>
                        <input type="text" name="judul" class="form-control" required placeholder="Contoh: Libur Nasional">
                    </div>
                    <div class="form-group">
                        <label>Isi Ringkas</label>
                        <textarea name="isi" class="form-control" rows="3" required placeholder="Tulis pesan pengumuman di sini..."></textarea>
                    </div>
                    <button type="submit" name="kirim_pengumuman" class="btn btn-primary" style="width: 100%;"><i class="fas fa-paper-plane"></i> Kirim Broadcast Sekarang</button>
                </form>
            </div>
        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
