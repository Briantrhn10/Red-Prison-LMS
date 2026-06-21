<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$nama_admin = $_SESSION['nama'];
$pesan = '';

// Handle Tambah Guru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_guru'])) {
    $nip = $conn->real_escape_string($_POST['nip']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $cek = $conn->query("SELECT id FROM users WHERE nip_nis='$nip' OR email='$email'");
    if ($cek->num_rows > 0) {
        $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Gagal: NIP atau Email sudah terdaftar!</div>";
    } else {
        $sql = "INSERT INTO users (role, nip_nis, nama, email, password) VALUES ('guru', '$nip', '$nama', '$email', '$password')";
        if ($conn->query($sql) === TRUE) {
            $pesan = "<div class='badge badge-success' style='margin-bottom:15px; display:inline-block;'>Guru berhasil ditambahkan!</div>";
        } else {
            $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Error: " . $conn->error . "</div>";
        }
    }
}

// Handle Update Guru
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_guru'])) {
    $guru_id = (int)$_POST['guru_id'];
    $nip = $conn->real_escape_string($_POST['nip']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $email = $conn->real_escape_string($_POST['email']);
    
    $query = "UPDATE users SET nip_nis='$nip', nama='$nama', email='$email' WHERE id=$guru_id AND role='guru'";
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $query = "UPDATE users SET nip_nis='$nip', nama='$nama', email='$email', password='$password' WHERE id=$guru_id AND role='guru'";
    }

    if ($conn->query($query) === TRUE) {
        $pesan = "<div class='badge badge-success' style='margin-bottom:15px; display:inline-block;'>Data Guru berhasil diupdate!</div>";
    } else {
        $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Error: " . $conn->error . "</div>";
    }
}

// Handle Hapus Guru
if (isset($_GET['hapus'])) {
    $guru_id = intval($_GET['hapus']);
    // Because of foreign key constraints (ON DELETE CASCADE), deleting user will delete their materi, tugas, etc.
    if ($conn->query("DELETE FROM users WHERE id=$guru_id AND role='guru'")) {
        $pesan = "<div class='badge badge-success' style='margin-bottom:15px; display:inline-block;'>Guru berhasil dihapus!</div>";
    } else {
        $pesan = "<div class='badge badge-danger' style='margin-bottom:15px; display:inline-block;'>Gagal menghapus: " . $conn->error . "</div>";
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $guru_id = intval($_GET['edit']);
    $res = $conn->query("SELECT * FROM users WHERE id=$guru_id AND role='guru'");
    if ($res->num_rows > 0) {
        $edit_data = $res->fetch_assoc();
    }
}

// Ambil semua data guru
$guru_list = $conn->query("SELECT * FROM users WHERE role='guru' ORDER BY nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Guru - Red Prison</title>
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
                <input type="text" placeholder="Cari guru...">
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
                <?php echo get_avatar_html($nama_admin, $_SESSION['foto_profil'] ?? null, 'width: 32px; height: 32px; font-size: 0.8rem; background-color: var(--primary-color);'); ?>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <div class="page-header">
                <h1 class="page-title">Kelola Data Guru</h1>
                <p class="page-subtitle">Tambah, edit, dan hapus data guru dari sistem.</p>
            </div>

            <?php echo $pesan; ?>

            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px;">
                <!-- Form Tambah/Edit Guru -->
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title"><?php echo $edit_data ? 'Edit Data Guru' : 'Tambah Guru Baru'; ?></h2>
                        <?php if($edit_data): ?>
                            <a href="guru_list.php" class="btn" style="font-size: 0.8rem; padding: 4px 8px;">Batal Edit</a>
                        <?php endif; ?>
                    </div>
                    <form method="POST" action="guru_list.php">
                        <?php if($edit_data): ?>
                            <input type="hidden" name="guru_id" value="<?php echo $edit_data['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>NIP</label>
                            <input type="text" name="nip" class="form-control" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['nip_nis']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required value="<?php echo $edit_data ? htmlspecialchars($edit_data['email']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Password <?php echo $edit_data ? '(Kosongkan jika tidak diubah)' : ''; ?></label>
                            <input type="password" name="password" class="form-control" <?php echo $edit_data ? '' : 'required'; ?>>
                        </div>
                        
                        <?php if($edit_data): ?>
                            <button type="submit" name="edit_guru" class="btn btn-primary" style="width: 100%;">Update Guru</button>
                        <?php else: ?>
                            <button type="submit" name="tambah_guru" class="btn btn-primary" style="width: 100%;">Tambah Guru</button>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Daftar Guru -->
                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Daftar Semua Guru</h2>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Guru</th>
                                    <th>NIP</th>
                                    <th>Email</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($guru_list->num_rows > 0): ?>
                                    <?php $no = 1; while($row = $guru_list->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <?php echo get_avatar_html($row['nama'], $row['foto_profil'], 'width: 30px; height: 30px; font-size: 0.7rem;'); ?>
                                                <strong><?php echo htmlspecialchars($row['nama']); ?></strong>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['nip_nis']); ?></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td>
                                            <div style="display: flex; gap: 5px;">
                                                <a href="guru_list.php?edit=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-edit"></i> Edit</a>
                                                <a href="guru_list.php?hapus=<?php echo $row['id']; ?>" class="btn" style="background-color: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Peringatan: Menghapus guru ini akan MENGHAPUS SEMUA kelas, mapel, materi, dan tugas yang ia ajarkan! Yakin?');"><i class="fas fa-trash"></i> Hapus</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 20px;">Belum ada data guru.</td>
                                    </tr>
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
