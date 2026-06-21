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

// Handle Tambah Tugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_tugas'])) {
    $judul = $conn->real_escape_string($_POST['judul']);
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    $deadline = $conn->real_escape_string($_POST['deadline']); // format: YYYY-MM-DD\THH:MM
    $km_id = (int)$_POST['kelas_mapel_id'];
    
    // Convert deadline format if needed or direct insert (DATETIME format is YYYY-MM-DD HH:MM:SS)
    $deadline_db = date('Y-m-d H:i:s', strtotime($deadline));
    
    // Handle File Upload (optional file from teacher)
    $file_path = '';
    if (!empty($_FILES['file_tugas']['name'])) {
        $file_name = $_FILES['file_tugas']['name'];
        $file_tmp = $_FILES['file_tugas']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = uniqid('tugas_') . '.' . $file_ext;
        if (!is_dir('uploads/tugas')) mkdir('uploads/tugas', 0777, true);
        $upload_dir = 'uploads/tugas/';
        
        if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
            $file_path = $upload_dir . $new_file_name;
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Gagal mengupload file tugas.</div>";
        }
    }
    
    if (empty($pesan)) {
        $sql = "INSERT INTO tugas (guru_id, kelas_mapel_id, judul, deskripsi, file_path, deadline) VALUES ($user_id, $km_id, '$judul', '$deskripsi', '$file_path', '$deadline_db')";
        if ($conn->query($sql) === TRUE) {
            $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Tugas berhasil ditambahkan!</div>";
            
            // --- Notification Logic ---
            $kelas_info_q = $conn->query("SELECT kelas_id FROM kelas_mapel WHERE id=$km_id");
            if ($kelas_info_q->num_rows > 0) {
                $k_id = $kelas_info_q->fetch_assoc()['kelas_id'];
                $murid_q = $conn->query("SELECT id FROM users WHERE role='murid' AND kelas_id=$k_id");
                
                $notif_pesan = "Tugas Baru: " . $judul;
                $tugas_id_baru = $conn->insert_id;
                $notif_link = "tugas_murid.php?view_id=" . $tugas_id_baru;
                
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

// Handle Hapus Tugas
if (isset($_GET['hapus'])) {
    $tugas_id = intval($_GET['hapus']);
    
    // Dapatkan path file untuk dihapus secara fisik
    if ($role == 'admin') {
        $cek_file = $conn->query("SELECT file_path FROM tugas WHERE id=$tugas_id");
    } else {
        $cek_file = $conn->query("SELECT file_path FROM tugas WHERE id=$tugas_id AND guru_id=$user_id");
    }
    if ($cek_file->num_rows > 0) {
        $row = $cek_file->fetch_assoc();
        if (!empty($row['file_path']) && file_exists($row['file_path'])) {
            unlink($row['file_path']);
        }
        
        // Catatan: ON DELETE CASCADE akan menghapus pengumpulan_tugas yang terkait
        if ($role == 'admin') {
            $conn->query("DELETE FROM tugas WHERE id=$tugas_id");
        } else {
            $conn->query("DELETE FROM tugas WHERE id=$tugas_id AND guru_id=$user_id");
        }
        $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Tugas berhasil dihapus!</div>";
    }
}

// Handle Penilaian Tugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_nilai'])) {
    $pengumpulan_id = intval($_POST['pengumpulan_id']);
    $nilai = intval($_POST['nilai']);
    
    $sql_nilai = "UPDATE pengumpulan_tugas SET nilai=$nilai, status='Dinilai' WHERE id=$pengumpulan_id";
    if ($conn->query($sql_nilai)) {
        $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Nilai berhasil disimpan!</div>";
        
        // --- Notifikasi Nilai ---
        $pt_query = $conn->query("SELECT pt.murid_id, t.judul, t.id as tugas_id FROM pengumpulan_tugas pt JOIN tugas t ON pt.tugas_id = t.id WHERE pt.id = $pengumpulan_id");
        if ($pt_query->num_rows > 0) {
            $pt_data = $pt_query->fetch_assoc();
            $m_id = $pt_data['murid_id'];
            $judul = $pt_data['judul'];
            $tugas_id_notif = $pt_data['tugas_id'];
            
            $notif_pesan = "Selamat! Tugas '" . $conn->real_escape_string($judul) . "' telah dinilai. Nilai Anda: $nilai/100";
            $notif_link = "tugas_murid.php?view_id=" . $tugas_id_notif;
            $conn->query("INSERT INTO notifikasi (user_id, pesan, link_url) VALUES ($m_id, '$notif_pesan', '$notif_link')");
        }
        // ------------------------
    } else {
        $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Gagal menyimpan nilai.</div>";
    }
}

// Menentukan mode halaman (List Tugas vs Detail Tugas)
$view_id = isset($_GET['view_id']) ? intval($_GET['view_id']) : 0;
$tugas_detail = null;
if ($view_id > 0) {
    if ($role == 'admin') {
        $td_query = $conn->query("SELECT * FROM tugas WHERE id=$view_id");
    } else {
        $td_query = $conn->query("SELECT * FROM tugas WHERE id=$view_id AND guru_id=$user_id");
    }
    if ($td_query->num_rows > 0) {
        $tugas_detail = $td_query->fetch_assoc();
        $active_km_id = $tugas_detail['kelas_mapel_id']; // Update active km_id based on viewing task
    }
}

// Mengambil Data Daftar Tugas
$tugas_list = null;
$kelas_info = null;
if ($active_km_id > 0) {
    $tugas_list = $conn->query("SELECT * FROM tugas WHERE kelas_mapel_id=$active_km_id ORDER BY created_at DESC");
    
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
    <title>Kelola Tugas - Red Prison</title>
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
                <input type="text" placeholder="Cari tugas...">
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
                    <h1 class="page-title">Kelola Tugas</h1>
                    <p class="page-subtitle">Buat tugas baru dan periksa pekerjaan murid Anda.</p>
                </div>
                <?php if(!$view_id): ?>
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
                <?php endif; ?>
            </div>

            <?php echo $pesan; ?>

            <?php if($tugas_detail): ?>
                <!-- DETAIL TUGAS & PENILAIAN -->
                <div class="page-header" style="margin-top: -10px;">
                    <a href="tugas_guru.php?kelas_mapel_id=<?php echo $active_km_id; ?>" class="btn" style="background: transparent; padding: 0; color: var(--text-secondary); margin-bottom: 10px; display: inline-block;">&larr; Kembali ke Daftar Tugas</a>
                    <h2 class="page-title" style="font-size: 1.5rem;">Detail & Penilaian: <?php echo htmlspecialchars($tugas_detail['judul']); ?></h2>
                    <p class="page-subtitle">Deadline: <span style="color: #ef4444; font-weight: bold;"><?php echo date('d M Y, H:i', strtotime($tugas_detail['deadline'])); ?></span></p>
                </div>

                <div class="panel" style="margin-bottom: 24px;">
                    <div class="panel-header">
                        <h2 class="panel-title">Instruksi Tugas</h2>
                    </div>
                    <div style="font-size: 1.05rem; line-height: 1.6; color: var(--text-primary); white-space: pre-wrap; margin-bottom: 20px;"><?php echo htmlspecialchars($tugas_detail['deskripsi']); ?></div>
                    
                    <?php if(!empty($tugas_detail['file_path'])): 
                        $file_ext = strtolower(pathinfo($tugas_detail['file_path'], PATHINFO_EXTENSION));
                    ?>
                        <div style="padding: 15px; background-color: var(--bg-color); border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <i class="fas fa-file-<?php echo $file_ext == 'pdf' ? 'pdf' : 'alt'; ?>" style="font-size: 2rem; color: var(--primary-color);"></i>
                                <div>
                                    <div style="font-weight: 600;">Lampiran Tugas</div>
                                    <div style="font-size: 0.85rem; color: var(--text-secondary);">Siswa bisa melihat file ini sebagai referensi pengerjaan.</div>
                                </div>
                            </div>
                            <a href="<?php echo htmlspecialchars($tugas_detail['file_path']); ?>" target="_blank" class="btn btn-primary"><i class="fas fa-download"></i> Unduh Lampiran</a>
                        </div>
                        
                        <?php if($file_ext == 'pdf'): 
                            $proxy_url = "read_pdf.php?f=" . base64_encode($tugas_detail['file_path']);
                        ?>
                        <div style="width: 100%; height: 500px; border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; background-color: #f1f5f9; margin-bottom: 20px;">
                            <iframe src="<?php echo $proxy_url; ?>#toolbar=0" width="100%" height="100%" style="border: none;"></iframe>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Daftar Pengumpulan Murid</h2>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th>Waktu Pengumpulan</th>
                                    <th>File/Komentar</th>
                                    <th>Status</th>
                                    <th>Beri Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $pengumpulan = $conn->query("SELECT pt.*, u.nama, u.nip_nis FROM pengumpulan_tugas pt JOIN users u ON pt.murid_id = u.id WHERE pt.tugas_id = $view_id ORDER BY pt.submitted_at DESC");
                                if($pengumpulan->num_rows > 0):
                                    while($p = $pengumpulan->fetch_assoc()):
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($p['nama']); ?></strong>
                                        <div style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($p['nip_nis']); ?></div>
                                    </td>
                                    <td><?php echo date('d M Y, H:i', strtotime($p['submitted_at'])); ?></td>
                                    <td>
                                        <?php if(!empty($p['file_path'])): ?>
                                            <a href="<?php echo $p['file_path']; ?>" target="_blank" class="btn" style="background-color: #dbeafe; color: #1d4ed8; padding: 4px 8px; font-size: 0.75rem; border: none; margin-bottom: 5px;"><i class="fas fa-file-download"></i> Unduh File</a>
                                        <?php endif; ?>
                                        <?php if(!empty($p['komentar'])): ?>
                                            <div style="font-size: 0.8rem; background-color: var(--bg-color); padding: 5px; border-radius: 4px; margin-top: 5px; color: var(--text-primary);">
                                                "<?php echo htmlspecialchars($p['komentar']); ?>"
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if($p['status'] == 'Dinilai'): ?>
                                            <span class="badge badge-success">Dinilai</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Menunggu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="min-width: 150px;">
                                        <form method="POST" action="tugas_guru.php?view_id=<?php echo $view_id; ?>&kelas_mapel_id=<?php echo $active_km_id; ?>" style="display: flex; gap: 5px;">
                                            <input type="hidden" name="pengumpulan_id" value="<?php echo $p['id']; ?>">
                                            <input type="number" name="nilai" min="0" max="100" class="form-control" style="width: 70px; padding: 5px;" value="<?php echo $p['nilai']; ?>" required>
                                            <button type="submit" name="simpan_nilai" class="btn btn-primary" style="padding: 5px 10px;">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="5" style="text-align: center; padding: 20px;">Belum ada murid yang mengumpulkan tugas ini.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif($active_km_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-tasks" style="font-size: 3rem; color: var(--text-secondary); margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Pilih Kelas Terlebih Dahulu</h3>
                    <p style="color: var(--text-secondary);">Gunakan menu dropdown di pojok kanan atas untuk memilih kelas dan mata pelajaran yang ingin Anda kelola tugasnya.</p>
                </div>
            <?php else: ?>
                <!-- LIST TUGAS & FORM TAMBAH -->
                <div style="display: grid; grid-template-columns: <?php echo $role == 'admin' ? '1fr' : '1fr 2fr'; ?>; gap: 24px;">
                    
                    <?php if ($role != 'admin'): ?>
                    <!-- Form Tambah Tugas -->
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="panel-title">Buat Tugas Baru</h2>
                        </div>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="kelas_mapel_id" value="<?php echo $active_km_id; ?>">
                            <div class="form-group">
                                <label>Judul Tugas</label>
                                <input type="text" name="judul" class="form-control" required placeholder="Contoh: PR Matematika Bab 2">
                            </div>
                            <div class="form-group">
                                <label>Deskripsi & Instruksi</label>
                                <textarea name="deskripsi" class="form-control" rows="4" placeholder="Jelaskan instruksi tugas di sini..." required></textarea>
                            </div>
                            <div class="form-group">
                                <label>Batas Waktu (Deadline)</label>
                                <input type="datetime-local" name="deadline" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label>Lampiran File (Opsional)</label>
                                <input type="file" name="file_tugas" class="form-control">
                            </div>
                            <button type="submit" name="tambah_tugas" class="btn btn-primary" style="width: 100%;">Terbitkan Tugas</button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <!-- Daftar Tugas -->
                    <div class="panel">
                        <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <h2 class="panel-title" style="margin-bottom: 0;">Daftar Tugas Aktif Kelas Ini</h2>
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
                                        <th>Judul & Deadline</th>
                                        <th>Statistik</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if($tugas_list && $tugas_list->num_rows > 0): ?>
                                        <?php while($row = $tugas_list->fetch_assoc()): 
                                            $tugas_id = $row['id'];
                                            $jum_kumpul = $conn->query("SELECT COUNT(*) as c FROM pengumpulan_tugas WHERE tugas_id=$tugas_id")->fetch_assoc()['c'];
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['judul']); ?></strong>
                                                <div style="font-size: 0.8rem; color: #ef4444; margin-top: 4px;">
                                                    <i class="far fa-clock"></i> Deadline: <?php echo date('d M Y, H:i', strtotime($row['deadline'])); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary" style="background-color: #dbeafe; color: #1d4ed8;">
                                                    <?php echo $jum_kumpul; ?> Terkumpul
                                                </span>
                                            </td>
                                            <td>
                                                <div style="display: flex; gap: 5px;">
                                                    <a href="tugas_guru.php?view_id=<?php echo $row['id']; ?>&kelas_mapel_id=<?php echo $active_km_id; ?>" class="btn btn-primary" style="padding: 4px 10px; font-size: 0.75rem;">Lihat / Nilai</a>
                                                    <a href="tugas_guru.php?hapus=<?php echo $row['id']; ?>&kelas_mapel_id=<?php echo $active_km_id; ?>" class="btn" style="background-color: #fee2e2; color: #ef4444; border: 1px solid #fca5a5; padding: 4px 10px; font-size: 0.75rem;" onclick="return confirm('Yakin ingin menghapus tugas ini?');"><i class="fas fa-trash"></i></a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" style="text-align: center; padding: 20px;">Belum ada tugas yang dibuat untuk kelas ini.</td>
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
