<?php
session_start();
require_once 'includes/db.php';

// Cek apakah sudah login dan role adalah murid
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'murid') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$pesan = '';

// Dapatkan kelas_id murid
$query_kelas = $conn->query("SELECT kelas_id FROM users WHERE id=$user_id");
$row_kelas = $query_kelas->fetch_assoc();
$kelas_id = $row_kelas['kelas_id'] ?? 0;

$active_km_id = isset($_GET['kelas_mapel_id']) ? (int)$_GET['kelas_mapel_id'] : 0;

// Dapatkan daftar mapel untuk dropdown filter
$mapel_list = [];
if ($kelas_id > 0) {
    $m_query = $conn->query("
        SELECT km.id as kelas_mapel_id, m.nama_pelajaran
        FROM kelas_mapel km
        JOIN mata_pelajaran m ON km.mapel_id = m.id
        WHERE km.kelas_id = $kelas_id
        ORDER BY m.nama_pelajaran ASC
    ");
    while($r = $m_query->fetch_assoc()) {
        $mapel_list[] = $r;
    }
}

// Handle Pengumpulan Tugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kumpul_tugas'])) {
    $tugas_id = intval($_POST['tugas_id']);
    $komentar = $conn->real_escape_string($_POST['komentar']);
    
    // Cek apakah sudah pernah mengumpulkan
    $cek_pengumpulan = $conn->query("SELECT id, file_path FROM pengumpulan_tugas WHERE tugas_id=$tugas_id AND murid_id=$user_id");
    
    // Handle File Upload
    $file_path = '';
    if (!empty($_FILES['file_jawaban']['name'])) {
        $file_name = $_FILES['file_jawaban']['name'];
        $file_tmp = $_FILES['file_jawaban']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $new_file_name = uniqid('jawaban_') . '.' . $file_ext;
        $upload_dir = 'uploads/tugas/';
        
        // Buat folder jika belum ada
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        if (move_uploaded_file($file_tmp, $upload_dir . $new_file_name)) {
            $file_path = $upload_dir . $new_file_name;
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Gagal mengupload file tugas.</div>";
        }
    }
    
    if (empty($pesan)) {
        if ($cek_pengumpulan->num_rows > 0) {
            // Update pengumpulan yang ada
            $row = $cek_pengumpulan->fetch_assoc();
            
            // Hapus file lama jika ada file baru yang diupload
            if (!empty($file_path) && !empty($row['file_path']) && file_exists($row['file_path'])) {
                unlink($row['file_path']);
            }
            
            $file_sql_update = !empty($file_path) ? ", file_path='$file_path'" : "";
            $sql = "UPDATE pengumpulan_tugas SET komentar='$komentar', status='Menunggu Penilaian' $file_sql_update WHERE tugas_id=$tugas_id AND murid_id=$user_id";
        } else {
            // Insert pengumpulan baru
            $sql = "INSERT INTO pengumpulan_tugas (tugas_id, murid_id, file_path, komentar) VALUES ($tugas_id, $user_id, '$file_path', '$komentar')";
        }
        
        if ($conn->query($sql) === TRUE) {
            $pesan = "<div class='badge badge-success' style='padding: 10px; margin-bottom: 20px;'>Tugas berhasil dikumpulkan!</div>";
            
            // --- Notification Logic (Murid ke Guru) ---
            $tugas_q = $conn->query("SELECT guru_id, judul FROM tugas WHERE id=$tugas_id");
            if ($tugas_q->num_rows > 0) {
                $tg = $tugas_q->fetch_assoc();
                $g_id = $tg['guru_id'];
                $judul_tugas = $tg['judul'];
                
                $notif_pesan = $nama . " mengumpulkan tugas: " . $judul_tugas;
                $notif_link = "tugas_guru.php?view_id=" . $tugas_id;
                
                $notif_pesan_db = $conn->real_escape_string($notif_pesan);
                $conn->query("INSERT INTO notifikasi (user_id, pesan, link_url) VALUES ($g_id, '$notif_pesan_db', '$notif_link')");
            }
            // ------------------------------------------
        } else {
            $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Error: " . $conn->error . "</div>";
        }
    }
}

$view_id = isset($_GET['view_id']) ? intval($_GET['view_id']) : 0;
$tugas_detail = null;
$pengumpulan_detail = null;

if ($view_id > 0) {
    // Validasi apakah tugas ini untuk kelas murid
    $td_query = $conn->query("
        SELECT t.*, u.nama as guru_nama, mp.nama_pelajaran 
        FROM tugas t 
        JOIN users u ON t.guru_id = u.id 
        JOIN kelas_mapel km ON t.kelas_mapel_id = km.id
        JOIN mata_pelajaran mp ON km.mapel_id = mp.id
        WHERE t.id=$view_id AND km.kelas_id = $kelas_id
    ");
    if ($td_query->num_rows > 0) {
        $tugas_detail = $td_query->fetch_assoc();
        
        // Cek status pengumpulan
        $pd_query = $conn->query("SELECT * FROM pengumpulan_tugas WHERE tugas_id=$view_id AND murid_id=$user_id");
        if ($pd_query->num_rows > 0) {
            $pengumpulan_detail = $pd_query->fetch_assoc();
        }
    } else {
        $pesan = "<div class='badge badge-danger' style='padding: 10px; margin-bottom: 20px;'>Tugas tidak ditemukan atau tidak diperuntukkan bagi kelas Anda.</div>";
    }
}

// Mengambil Data Tugas List
$tugas_list = null;
if ($kelas_id > 0 && $view_id == 0) {
    $sql_tugas = "
        SELECT t.*, u.nama as guru_nama, pt.status, pt.nilai, mp.nama_pelajaran 
        FROM tugas t 
        JOIN users u ON t.guru_id = u.id 
        JOIN kelas_mapel km ON t.kelas_mapel_id = km.id
        JOIN mata_pelajaran mp ON km.mapel_id = mp.id
        LEFT JOIN pengumpulan_tugas pt ON t.id = pt.tugas_id AND pt.murid_id = $user_id
        WHERE km.kelas_id = $kelas_id
    ";
    
    if ($active_km_id > 0) {
        $sql_tugas .= " AND km.id = $active_km_id";
    }
    
    $sql_tugas .= " ORDER BY t.deadline ASC";
    $tugas_list = $conn->query($sql_tugas);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas & Ujian - Red Prison</title>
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
            <?php echo $pesan; ?>

            <?php if($view_id > 0 && $tugas_detail): ?>
                <!-- DETAIL TUGAS & PENGUMPULAN -->
                <div class="page-header">
                    <a href="tugas_murid.php<?php echo $active_km_id > 0 ? '?kelas_mapel_id='.$active_km_id : ''; ?>" class="btn" style="background: transparent; padding: 0; color: var(--text-secondary); margin-bottom: 10px; display: inline-block;">&larr; Kembali ke Daftar Tugas</a>
                    <h1 class="page-title"><?php echo htmlspecialchars($tugas_detail['judul']); ?></h1>
                    <p class="page-subtitle">
                        Mata Pelajaran: <span class="badge badge-primary"><?php echo htmlspecialchars($tugas_detail['nama_pelajaran']); ?></span> | 
                        Oleh: Guru <?php echo htmlspecialchars($tugas_detail['guru_nama']); ?> | 
                        Deadline: <?php echo date('d M Y, H:i', strtotime($tugas_detail['deadline'])); ?>
                    </p>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                    <!-- Instruksi Tugas -->
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="panel-title">Instruksi Tugas</h2>
                        </div>
                        <div style="line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($tugas_detail['deskripsi'])); ?>
                        </div>
                        <?php if(!empty($tugas_detail['file_path'])): 
                            $file_ext = strtolower(pathinfo($tugas_detail['file_path'], PATHINFO_EXTENSION));
                        ?>
                            <div style="margin-top: 20px;">
                                <div style="padding: 15px; background-color: var(--bg-color); border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <i class="fas fa-file-<?php echo $file_ext == 'pdf' ? 'pdf' : 'alt'; ?>" style="font-size: 2rem; color: var(--primary-color);"></i>
                                        <div>
                                            <div style="font-weight: 600;">Lampiran Tugas</div>
                                            <div style="font-size: 0.85rem; color: var(--text-secondary);">Silakan lihat atau unduh file materi tugas.</div>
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
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Form Pengumpulan -->
                    <div class="panel">
                        <div class="panel-header">
                            <h2 class="panel-title">Pengumpulan Tugas Anda</h2>
                        </div>
                        
                        <?php if($pengumpulan_detail && $pengumpulan_detail['status'] == 'Dinilai'): ?>
                            <!-- Sudah dinilai -->
                            <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; padding: 20px; border-radius: 8px; text-align: center; margin-bottom: 15px;">
                                <h3 style="color: #166534; font-size: 1.2rem; margin-bottom: 10px;">Tugas Telah Dinilai</h3>
                                <div style="font-size: 3rem; font-weight: bold; color: #15803d;"><?php echo $pengumpulan_detail['nilai']; ?> <span style="font-size: 1rem; color: #166534; font-weight: normal;">/ 100</span></div>
                            </div>
                            <p style="color: var(--text-secondary); text-align: center;">Anda tidak dapat mengubah jawaban karena tugas telah dinilai oleh guru.</p>
                            <?php if(!empty($pengumpulan_detail['file_path'])): ?>
                                <div style="text-align: center; margin-top: 15px;">
                                    <a href="<?php echo $pengumpulan_detail['file_path']; ?>" target="_blank" class="btn btn-primary" style="font-size: 0.8rem;"><i class="fas fa-file"></i> Lihat File Jawaban Anda</a>
                                </div>
                            <?php endif; ?>
                        
                        <?php else: ?>
                            <!-- Belum dinilai / Belum kumpul -->
                            <?php if($pengumpulan_detail): ?>
                                <div class="badge badge-warning" style="padding: 10px; margin-bottom: 20px; display: block; text-align: center;">Status: Menunggu Penilaian</div>
                                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 15px;">Anda dapat mengupdate jawaban Anda sebelum tugas dinilai atau sebelum deadline.</p>
                            <?php endif; ?>
                            
                            <form method="POST" action="tugas_murid.php?view_id=<?php echo $view_id; ?><?php echo $active_km_id > 0 ? '&kelas_mapel_id='.$active_km_id : ''; ?>" enctype="multipart/form-data">
                                <input type="hidden" name="tugas_id" value="<?php echo $view_id; ?>">
                                <div class="form-group">
                                    <label>Upload File Jawaban <?php echo $pengumpulan_detail ? '(Biarkan kosong jika tidak ingin mengubah file)' : '(Wajib)'; ?></label>
                                    <input type="file" name="file_jawaban" class="form-control" <?php echo $pengumpulan_detail ? '' : 'required'; ?>>
                                    <?php if($pengumpulan_detail && !empty($pengumpulan_detail['file_path'])): ?>
                                        <div style="font-size: 0.8rem; margin-top: 5px;">File saat ini: <a href="<?php echo $pengumpulan_detail['file_path']; ?>" target="_blank">Lihat file</a></div>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label>Komentar Tambahan</label>
                                    <textarea name="komentar" class="form-control" rows="3" placeholder="Tulis catatan untuk guru Anda..."><?php echo $pengumpulan_detail ? htmlspecialchars($pengumpulan_detail['komentar']) : ''; ?></textarea>
                                </div>
                                <button type="submit" name="kumpul_tugas" class="btn btn-primary" style="width: 100%;"><i class="fas fa-paper-plane"></i> Kumpulkan Jawaban</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif($kelas_id == 0): ?>
                <div class="panel" style="text-align: center; padding: 50px 20px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #fbbf24; margin-bottom: 15px;"></i>
                    <h3 style="color: var(--text-primary);">Anda Belum Masuk Kelas</h3>
                    <p style="color: var(--text-secondary);">Anda harus dimasukkan ke dalam kelas terlebih dahulu untuk melihat tugas pelajaran.</p>
                </div>
            <?php else: ?>
                <!-- LIST TUGAS -->
                <div class="page-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h1 class="page-title">Tugas & Ujian</h1>
                        <p class="page-subtitle">Pantau dan kerjakan tugas-tugas yang diberikan oleh guru Anda.</p>
                    </div>
                    <div>
                        <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                            <select name="kelas_mapel_id" class="form-control" onchange="this.form.submit()" style="min-width: 250px;">
                                <option value="">-- Semua Mata Pelajaran --</option>
                                <?php foreach($mapel_list as $m): ?>
                                    <option value="<?php echo $m['kelas_mapel_id']; ?>" <?php echo $active_km_id == $m['kelas_mapel_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($m['nama_pelajaran']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-header">
                        <h2 class="panel-title">Daftar Tugas</h2>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Mata Pelajaran</th>
                                    <th>Tugas</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($tugas_list && $tugas_list->num_rows > 0): ?>
                                    <?php while($row = $tugas_list->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['nama_pelajaran']); ?></span></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['judul']); ?></strong>
                                            <div style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px;">
                                                Guru: <?php echo htmlspecialchars($row['guru_nama']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $deadline_time = strtotime($row['deadline']);
                                            $now = time();
                                            $is_late = $now > $deadline_time;
                                            
                                            echo date('d M Y, H:i', $deadline_time);
                                            if($is_late) {
                                                echo "<div style='color: #ef4444; font-size: 0.75rem; margin-top: 4px;'><i class='fas fa-exclamation-circle'></i> Terlewat</div>";
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if($row['status'] == 'Dinilai'): ?>
                                                <span class="badge badge-success">Selesai</span>
                                            <?php elseif($row['status'] == 'Menunggu Penilaian'): ?>
                                                <span class="badge badge-warning">Menunggu</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Belum</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($row['status'] == 'Dinilai'): ?>
                                                <strong style="color: #15803d;"><?php echo $row['nilai']; ?></strong>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="tugas_murid.php?view_id=<?php echo $row['id']; ?><?php echo $active_km_id > 0 ? '&kelas_mapel_id='.$active_km_id : ''; ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem;">Buka Tugas</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 20px;">Belum ada tugas yang tersedia.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
