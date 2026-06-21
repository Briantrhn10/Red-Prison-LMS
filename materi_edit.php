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
$pesan = '';

$materi_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$materi_data = null;

if ($materi_id > 0) {
    if ($role == 'admin') {
        $res = $conn->query("SELECT * FROM materi WHERE id=$materi_id");
    } else {
        $res = $conn->query("SELECT * FROM materi WHERE id=$materi_id AND guru_id=$user_id");
    }
    
    if ($res->num_rows > 0) {
        $materi_data = $res->fetch_assoc();
    } else {
        header("Location: materi_guru.php");
        exit;
    }
} else {
    header("Location: materi_guru.php");
    exit;
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_materi'])) {
    $judul = $conn->real_escape_string($_POST['judul']);
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    
    // File update handling
    $file_path = $materi_data['file_path']; // Keep existing
    $file_name = $_FILES['file_materi']['name'];
    $file_tmp = $_FILES['file_materi']['tmp_name'];
    
    if (!empty($file_name)) {
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = uniqid('materi_') . '.' . $file_ext;
        if (!is_dir('uploads/materi')) mkdir('uploads/materi', 0777, true);
        $upload_dir = 'uploads/materi/';
        
        if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
            // Delete old file if exists
            if (!empty($file_path) && file_exists($file_path)) {
                unlink($file_path);
            }
            $file_path = $upload_dir . $new_file_name;
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Gagal mengupload file baru.</div>";
        }
    }
    
    if (empty($pesan) || strpos($pesan, 'success') !== false) {
        $query = "UPDATE materi SET judul='$judul', deskripsi='$deskripsi', file_path='$file_path' WHERE id=$materi_id";
        if ($role != 'admin') {
            $query .= " AND guru_id=$user_id";
        }

        if ($conn->query($query) === TRUE) {
            $pesan = "<div class='badge badge-success' style='margin-bottom:15px; display:inline-block;'>Materi berhasil diperbarui!</div>";
            $materi_data['judul'] = $judul;
            $materi_data['deskripsi'] = $deskripsi;
            $materi_data['file_path'] = $file_path;
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Error: " . $conn->error . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Materi - Red Prison</title>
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
                <?php echo get_avatar_html($nama, $_SESSION['foto_profil'] ?? null, 'width: 32px; height: 32px; font-size: 0.8rem; background-color: var(--primary-color);'); ?>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 class="page-title">Edit Materi</h1>
                    <p class="page-subtitle">Perbarui detail judul atau deskripsi materi ini.</p>
                </div>
                <a href="materi_guru.php?kelas_mapel_id=<?php echo $materi_data['kelas_mapel_id']; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <?php echo $pesan; ?>

            <div class="panel" style="max-width: 600px;">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Judul Materi</label>
                        <input type="text" name="judul" class="form-control" required value="<?php echo htmlspecialchars($materi_data['judul']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="5"><?php echo htmlspecialchars($materi_data['deskripsi']); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>File Materi Saat Ini</label>
                        <?php if (!empty($materi_data['file_path'])): ?>
                            <div style="margin-bottom: 10px;">
                                <a href="<?php echo htmlspecialchars($materi_data['file_path']); ?>" target="_blank" class="badge badge-success" style="text-decoration:none;"><i class="fas fa-file"></i> Lihat Dokumen Saat Ini</a>
                            </div>
                        <?php else: ?>
                            <div style="margin-bottom: 10px; color: var(--text-secondary); font-size: 0.9rem;">Belum ada file materi.</div>
                        <?php endif; ?>
                        <label>Unggah Dokumen Baru (Abaikan jika tidak ingin mengganti file)</label>
                        <input type="file" name="file_materi" class="form-control">
                    </div>
                    <button type="submit" name="update_materi" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
