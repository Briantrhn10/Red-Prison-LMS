<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$nama_admin = $_SESSION['nama'];
$pesan = '';

$murid_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$murid_data = null;

if ($murid_id > 0) {
    $res = $conn->query("SELECT * FROM users WHERE id=$murid_id AND role='murid'");
    if ($res->num_rows > 0) {
        $murid_data = $res->fetch_assoc();
    } else {
        header("Location: murid_list.php");
        exit;
    }
} else {
    header("Location: murid_list.php");
    exit;
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_murid'])) {
    $nip = $conn->real_escape_string($_POST['nip']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $email = $conn->real_escape_string($_POST['email']);
    
    $query = "UPDATE users SET nip_nis='$nip', nama='$nama', email='$email' WHERE id=$murid_id AND role='murid'";
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $query = "UPDATE users SET nip_nis='$nip', nama='$nama', email='$email', password='$password' WHERE id=$murid_id AND role='murid'";
    }

    if ($conn->query($query) === TRUE) {
        $pesan = "<div class='badge badge-success' style='margin-bottom:15px; display:inline-block;'>Data Murid berhasil diupdate!</div>";
        // Refresh data
        $murid_data = $conn->query("SELECT * FROM users WHERE id=$murid_id AND role='murid'")->fetch_assoc();
    } else {
        $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Error: " . $conn->error . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Murid - Red Prison</title>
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
                <?php echo get_avatar_html($nama_admin, $_SESSION['foto_profil'] ?? null, 'width: 32px; height: 32px; font-size: 0.8rem; background-color: var(--primary-color);'); ?>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 class="page-title">Edit Data Murid</h1>
                    <p class="page-subtitle">Perbarui detail profil siswa.</p>
                </div>
                <a href="murid_list.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>

            <?php echo $pesan; ?>

            <div class="panel" style="max-width: 600px;">
                <form method="POST">
                    <div class="form-group">
                        <label>NIS</label>
                        <input type="text" name="nip" class="form-control" required value="<?php echo htmlspecialchars($murid_data['nip_nis']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" required value="<?php echo htmlspecialchars($murid_data['nama']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($murid_data['email']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <button type="submit" name="update_murid" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
