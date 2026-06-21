<?php
session_start();
require_once 'includes/db.php';

// Cek apakah sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$pesan = '';

// Ambil data user saat ini
$user_query = $conn->query("SELECT * FROM users WHERE id=$user_id");
$user_data = $user_query->fetch_assoc();

// Handle Update Profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profil'])) {
    $nama = $conn->real_escape_string($_POST['nama']);
    $no_hp = $conn->real_escape_string($_POST['no_hp']);
    $alamat = $conn->real_escape_string($_POST['alamat']);
    
    // Update Password jika diisi
    $password_sql = "";
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $password_sql = ", password='$password'";
    }
    
    // Handle Upload Foto Profil
    $foto_profil_sql = "";
    if (!empty($_FILES['foto_profil']['name'])) {
        $file_name = $_FILES['foto_profil']['name'];
        $file_tmp = $_FILES['foto_profil']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($file_ext, $allowed_ext)) {
            $new_file_name = uniqid('profil_') . '.' . $file_ext;
            $upload_dir = 'uploads/profil/';
            
            if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
                $file_path = $upload_dir . $new_file_name;
                $foto_profil_sql = ", foto_profil='$file_path'";
                
                // Hapus foto lama
                if (!empty($user_data['foto_profil']) && file_exists($user_data['foto_profil'])) {
                    unlink($user_data['foto_profil']);
                }
                
                // Update session
                $_SESSION['foto_profil'] = $file_path;
            } else {
                $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Gagal mengupload foto profil.</div>";
            }
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Format file tidak diizinkan. Gunakan JPG, PNG, atau GIF.</div>";
        }
    }
    
    if (empty($pesan)) {
        $sql = "UPDATE users SET nama='$nama', no_hp='$no_hp', alamat='$alamat' $password_sql $foto_profil_sql WHERE id=$user_id";
        if ($conn->query($sql) === TRUE) {
            $_SESSION['nama'] = $nama; // Update session nama
            $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Profil berhasil diperbarui!</div>";
            
            // Refresh data
            $user_query = $conn->query("SELECT * FROM users WHERE id=$user_id");
            $user_data = $user_query->fetch_assoc();
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Error: " . $conn->error . "</div>";
        }
    }
}

// Fungsi helper untuk menampilkan avatar
function render_avatar($nama, $foto_path, $size = 32) {
    if (!empty($foto_path) && file_exists($foto_path)) {
        return "<img src='$foto_path' alt='Avatar' style='width: {$size}px; height: {$size}px; border-radius: 50%; object-fit: cover;'>";
    } else {
        return "<div class='user-avatar' style='width: {$size}px; height: {$size}px; font-size: " . ($size/2.5) . "px; background-color: var(--primary-color); display: flex; align-items: center; justify-content: center;'>" . substr($nama, 0, 1) . "</div>";
    }
}

$avatar_html = render_avatar($_SESSION['nama'], isset($_SESSION['foto_profil']) ? $_SESSION['foto_profil'] : null);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - Red Prison</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-container { display: flex; gap: 30px; }
        .profile-card { flex: 1; text-align: center; }
        .profile-form { flex: 2; }
        .large-avatar { width: 120px; height: 120px; margin: 0 auto 15px auto; }
        .large-avatar img, .large-avatar .user-avatar { width: 100%; height: 100%; font-size: 3rem; }
    </style>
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
                <?php echo $avatar_html; ?>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <div class="page-header">
                <h1 class="page-title">Pengaturan Akun</h1>
                <p class="page-subtitle">Kelola informasi profil, foto, dan kredensial Anda.</p>
            </div>

            <?php echo $pesan; ?>

            <div class="profile-container">
                <div class="panel profile-card">
                    <div class="panel-header" style="justify-content: center; border-bottom: none;">
                        <h2 class="panel-title">Profil Saya</h2>
                    </div>
                    <div class="large-avatar">
                        <?php echo render_avatar($user_data['nama'], $user_data['foto_profil'], 120); ?>
                    </div>
                    <h3 style="margin-bottom: 5px;"><?php echo htmlspecialchars($user_data['nama']); ?></h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 15px;"><?php echo htmlspecialchars($user_data['email']); ?></p>
                    
                    <div style="background-color: var(--bg-color); padding: 15px; border-radius: 8px; text-align: left; font-size: 0.9rem;">
                        <div style="margin-bottom: 8px;"><strong>Role:</strong> <?php echo ucfirst($user_data['role']); ?></div>
                        <div style="margin-bottom: 8px;"><strong>NIS/NIP:</strong> <?php echo htmlspecialchars($user_data['nip_nis']); ?></div>
                        <div style="margin-bottom: 8px;"><strong>Bergabung:</strong> <?php echo date('d M Y', strtotime($user_data['created_at'])); ?></div>
                    </div>
                </div>

                <div class="panel profile-form">
                    <div class="panel-header">
                        <h2 class="panel-title">Update Data Diri</h2>
                    </div>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Foto Profil (Opsional, JPG/PNG)</label>
                            <input type="file" name="foto_profil" class="form-control" accept="image/*">
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($user_data['nama']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Nomor HP</label>
                                <input type="text" name="no_hp" class="form-control" value="<?php echo htmlspecialchars($user_data['no_hp'] ?? ''); ?>" placeholder="Contoh: 08123456789">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Alamat Lengkap</label>
                            <textarea name="alamat" class="form-control" rows="3"><?php echo htmlspecialchars($user_data['alamat'] ?? ''); ?></textarea>
                        </div>
                        
                        <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 20px 0;">
                        
                        <h3 style="font-size: 1rem; margin-bottom: 15px;">Keamanan Akun</h3>
                        <div class="form-group">
                            <label>Password Baru (Opsional)</label>
                            <input type="password" name="password" class="form-control" placeholder="Biarkan kosong jika tidak ingin mengubah password">
                        </div>
                        
                        <button type="submit" name="update_profil" class="btn btn-primary" style="margin-top: 10px;"><i class="fas fa-save"></i> Simpan Perubahan</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
