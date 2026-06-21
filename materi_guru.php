<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'guru'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$pesan = '';

$role = $_SESSION['role'];

// Ambil daftar kelas
if ($role == 'admin') {
    $jadwal_query = $conn->query("
        SELECT km.id as kelas_mapel_id, k.tingkat, k.nama_kelas, m.nama_pelajaran, u.nama as nama_guru
        FROM kelas_mapel km
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        JOIN users u ON km.guru_id = u.id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, m.nama_pelajaran ASC
    ");
} else {
    $jadwal_query = $conn->query("
        SELECT km.id as kelas_mapel_id, k.tingkat, k.nama_kelas, m.nama_pelajaran 
        FROM kelas_mapel km
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        WHERE km.guru_id = $user_id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, m.nama_pelajaran ASC
    ");
}

$active_km_id = isset($_GET['kelas_mapel_id']) ? (int)$_GET['kelas_mapel_id'] : 0;

// Handle Upload Materi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_materi'])) {
    $judul = $conn->real_escape_string($_POST['judul']);
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    $km_id = (int)$_POST['kelas_mapel_id'];
    
    // Handle File Upload
    $file_name = $_FILES['file_materi']['name'];
    $file_tmp = $_FILES['file_materi']['tmp_name'];
    
    $file_path = '';
    if (!empty($file_name)) {
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = uniqid('materi_') . '.' . $file_ext;
        if (!is_dir('uploads/materi')) mkdir('uploads/materi', 0777, true);
        $upload_dir = 'uploads/materi/';
        
        if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
            $file_path = $upload_dir . $new_file_name;
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Gagal mengupload file.</div>";
        }
    }
    
    if (empty($pesan)) {
        $sql = "INSERT INTO materi (guru_id, kelas_mapel_id, judul, deskripsi, file_path) VALUES ($user_id, $km_id, '$judul', '$deskripsi', '$file_path')";
        if ($conn->query($sql) === TRUE) {
            $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Materi berhasil ditambahkan!</div>";
            
            // --- Notification Logic ---
            $kelas_info_q = $conn->query("SELECT kelas_id FROM kelas_mapel WHERE id=$km_id");
            if ($kelas_info_q->num_rows > 0) {
                $k_id = $kelas_info_q->fetch_assoc()['kelas_id'];
                $murid_q = $conn->query("SELECT id FROM users WHERE role='murid' AND kelas_id=$k_id");
                
                $notif_pesan = "Materi Baru: " . $judul;
                $notif_link = "materi_murid.php";
                
                $notif_pesan_db = $conn->real_escape_string($notif_pesan);
                
                while($murid = $murid_q->fetch_assoc()) {
                    $m_id = $murid['id'];
                    $conn->query("INSERT INTO notifikasi (user_id, pesan, link_url) VALUES ($m_id, '$notif_pesan_db', '$notif_link')");
                }
            }
            // --------------------------
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Error: " . $conn->error . "</div>";
        }
    }
}

// Handle Hapus Materi
if (isset($_GET['hapus'])) {
    $materi_id = intval($_GET['hapus']);
    
    if ($role == 'admin') {
        $cek_file = $conn->query("SELECT file_path FROM materi WHERE id=$materi_id");
    } else {
        $cek_file = $conn->query("SELECT file_path FROM materi WHERE id=$materi_id AND guru_id=$user_id");
    }
    if ($cek_file->num_rows > 0) {
        $row = $cek_file->fetch_assoc();
        if (!empty($row['file_path']) && file_exists($row['file_path'])) {
            unlink($row['file_path']);
        }
        
        if ($role == 'admin') {
            $conn->query("DELETE FROM materi WHERE id=$materi_id");
        } else {
            $conn->query("DELETE FROM materi WHERE id=$materi_id AND guru_id=$user_id");
        }
        $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Materi berhasil dihapus!</div>";
    }
}

// Mengambil Data Materi
$materi_list = null;
$kelas_info = null;
if ($active_km_id > 0) {
    $materi_list = $conn->query("SELECT * FROM materi WHERE kelas_mapel_id=$active_km_id ORDER BY created_at DESC");
    
    $ki_query = $conn->query("
        SELECT u.nama as nama_guru, k.id as kelas_id
        FROM kelas_mapel km
        JOIN users u ON km.guru_id = u.id
        JOIN kelas k ON km.kelas_id = k.id
        WHERE km.id = $active_km_id
    ");
    if ($ki_query->num_rows > 0) {
        $kelas_info = $ki_query->fetch_assoc();
        $kelas_id = $kelas_info['kelas_id'];
        $jum_siswa = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='murid' AND kelas_id=$kelas_id")->fetch_assoc()['c'];
        $kelas_info['jumlah_siswa'] = $jum_siswa;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Materi - Red Prison</title>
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
                    <h1 class="page-title">Kelola Materi Pelajaran</h1>
                    <p class="page-subtitle">Unggah, edit, dan kelola materi belajar untuk kelas tertentu.</p>
                </div>
                <div>
                    <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                        <select name="kelas_mapel_id" class="form-control" onchange="this.form.submit()" style="min-width: 250px;">
                            <option value="">-- Pilih Kelas & Mapel --</option>
                            <?php 
                            $jadwal_query->data_seek(0);
                            while($j = $jadwal_query->fetch_assoc()): ?>
                                <option value="<?php echo $j['kelas_mapel_id']; ?>" <?php echo $active_km_id == $j['kelas_mapel_id'] ? 'selected' : ''; ?>>
                                    Kelas <?php echo htmlspecialchars($j['tingkat'] . ' ' . $j['nama_kelas']); ?> - <?php echo htmlspecialchars($j['nama_pelajaran']); ?> <?php echo $role == 'admin' ? '('.htmlspecialchars($j['nama_guru']).')' : ''; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>
            </div>

            <?php echo $pesan; ?>

            <?php if($active_km_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-book-open" style="font-size: 3rem; color: var(--text-secondary); margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Pilih Kelas Terlebih Dahulu</h3>
                    <p style="color: var(--text-secondary);">Gunakan menu dropdown di pojok kanan atas untuk memilih kelas dan mata pelajaran yang ingin Anda kelola materinya.</p>
                </div>
            <?php else: ?>
                <div style="<?php echo $role == 'admin' ? 'display: block;' : 'display: grid; grid-template-columns: 1fr 2fr; gap: 24px;'; ?>">
                    <!-- Form Tambah Materi -->
                    <?php if ($role != 'admin'): ?>
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="panel-title">Unggah Materi Baru</h2>
                        </div>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="kelas_mapel_id" value="<?php echo $active_km_id; ?>">
                            <div class="form-group">
                                <label>Judul Materi</label>
                                <input type="text" name="judul" class="form-control" required placeholder="Contoh: Bab 1: Pendahuluan">
                            </div>
                            <div class="form-group">
                                <label>Deskripsi (Opsional)</label>
                                <textarea name="deskripsi" class="form-control" rows="4" placeholder="Tuliskan penjelasan singkat materi ini..."></textarea>
                            </div>
                            <div class="form-group">
                                <label>File Materi (PDF, DOCX, ZIP, dll)</label>
                                <input type="file" name="file_materi" class="form-control" required>
                            </div>
                            <button type="submit" name="tambah_materi" class="btn btn-primary" style="width: 100%;">Upload Materi</button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Daftar Materi -->
                    <div class="panel">
                        <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <h2 class="panel-title" style="margin-bottom: 0;">Daftar Materi di Kelas Ini</h2>
                            <?php if($kelas_info): ?>
                            <div style="font-size: 0.85rem; color: var(--text-secondary); display: flex; gap: 10px;">
                                <span class="badge" style="background-color: var(--primary-color); color: white;"><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($kelas_info['nama_guru']); ?></span>
                                <span class="badge" style="background-color: var(--bg-color); color: var(--text-primary); border: 1px solid var(--border-color);"><i class="fas fa-users"></i> <?php echo $kelas_info['jumlah_siswa']; ?> Siswa</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul Materi</th>
                                        <th>Tanggal Upload</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($materi_list && $materi_list->num_rows > 0): ?>
                                        <?php $no = 1; while($row = $materi_list->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['judul']); ?></strong>
                                                <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px;">
                                                    <?php echo substr(htmlspecialchars($row['deskripsi']), 0, 50) . '...'; ?>
                                                </div>
                                            </td>
                                            <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 5px;">
                                                    <a href="materi_detail.php?id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-search"></i> Detail</a>
                                                    
                                                    <?php if ($role == 'admin'): ?>
                                                    <a href="materi_edit.php?id=<?php echo $row['id']; ?>" class="btn" style="background-color: var(--bg-color); border: 1px solid var(--border-color); color: var(--text-primary); padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-edit"></i> Edit</a>
                                                    <?php endif; ?>
                                                    
                                                    <a href="materi_guru.php?hapus=<?php echo $row['id']; ?>&kelas_mapel_id=<?php echo $active_km_id; ?>" class="btn" style="background-color: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Yakin ingin menghapus materi ini?');"><i class="fas fa-trash"></i> Hapus</a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; padding: 20px;">
                                                Belum ada materi yang diunggah untuk kelas ini.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
