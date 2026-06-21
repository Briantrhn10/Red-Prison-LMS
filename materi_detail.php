<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$nama = $_SESSION['nama'];
$role = $_SESSION['role'];

$materi_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($materi_id == 0) {
    header("Location: index.php");
    exit;
}

// Ambil detail materi
$query = "
    SELECT m.*, km.kelas_id, km.mapel_id, k.tingkat, k.nama_kelas, mp.nama_pelajaran, u.nama as nama_guru 
    FROM materi m 
    JOIN kelas_mapel km ON m.kelas_mapel_id = km.id 
    JOIN kelas k ON km.kelas_id = k.id 
    JOIN mata_pelajaran mp ON km.mapel_id = mp.id 
    JOIN users u ON m.guru_id = u.id 
    WHERE m.id = $materi_id
";
$res = $conn->query($query);

if ($res->num_rows == 0) {
    echo "Materi tidak ditemukan.";
    exit;
}

$materi = $res->fetch_assoc();

// Jika siswa, pastikan dia berada di kelas yang sesuai
if ($role == 'murid') {
    $cek_kelas = $conn->query("SELECT kelas_id FROM users WHERE id = $user_id")->fetch_assoc();
    if ($cek_kelas['kelas_id'] != $materi['kelas_id']) {
        echo "Anda tidak memiliki akses ke materi ini.";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($materi['judul']); ?> - Red Prison</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .materi-header {
            background-color: var(--primary-color);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 24px;
        }
        .materi-header h1 {
            margin: 0 0 10px 0;
            font-size: 2rem;
            color: white;
        }
        .materi-meta {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .materi-content {
            background: var(--surface-color);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 24px;
            border: 1px solid var(--border-color);
            min-height: 200px;
        }
        .materi-description {
            font-size: 1.05rem;
            line-height: 1.6;
            color: var(--text-primary);
            white-space: pre-wrap;
        }
        .materi-attachment {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background-color: var(--bg-color);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-top: 30px;
        }
        .materi-attachment-icon {
            font-size: 2rem;
            color: var(--primary-color);
        }
        .materi-attachment-info {
            flex-grow: 1;
        }
        .materi-attachment-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }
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
                <?php echo get_avatar_html($nama, $_SESSION['foto_profil'] ?? null, 'width: 32px; height: 32px; font-size: 0.8rem; background-color: var(--primary-color);'); ?>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <?php
            $back_url = "dashboard_siswa.php";
            if ($role == 'admin' || $role == 'guru') {
                $back_url = "materi_guru.php?kelas_mapel_id=" . $materi['kelas_mapel_id'];
            }
            ?>
            <a href="<?php echo $back_url; ?>" class="btn btn-secondary" style="margin-bottom: 20px; display: inline-flex;"><i class="fas fa-arrow-left"></i> Kembali</a>

            <div class="materi-header">
                <h1><?php echo htmlspecialchars($materi['judul']); ?></h1>
                <div class="materi-meta">
                    <span><i class="fas fa-book"></i> <?php echo htmlspecialchars($materi['nama_pelajaran']); ?></span>
                    <span><i class="fas fa-chalkboard"></i> Kelas <?php echo htmlspecialchars($materi['tingkat'] . ' ' . $materi['nama_kelas']); ?></span>
                    <span><i class="fas fa-user-tie"></i> Oleh: <?php echo htmlspecialchars($materi['nama_guru']); ?></span>
                    <span><i class="fas fa-calendar-alt"></i> Diposting: <?php echo date('d M Y', strtotime($materi['created_at'])); ?></span>
                </div>
            </div>

            <div class="materi-content">
                <h3 style="margin-top:0; margin-bottom: 20px; border-bottom: 2px solid var(--border-color); padding-bottom: 10px;">Deskripsi Materi</h3>
                <div class="materi-description"><?php echo !empty($materi['deskripsi']) ? htmlspecialchars($materi['deskripsi']) : '<span style="color: var(--text-secondary); font-style: italic;">Tidak ada deskripsi yang ditambahkan untuk materi ini.</span>'; ?></div>

                <?php if(!empty($materi['file_path'])): 
                    $file_ext = strtolower(pathinfo($materi['file_path'], PATHINFO_EXTENSION));
                ?>
                <div class="materi-attachment" style="margin-bottom: 20px;">
                    <div class="materi-attachment-icon">
                        <i class="fas fa-file-<?php echo $file_ext == 'pdf' ? 'pdf' : 'alt'; ?>"></i>
                    </div>
                    <div class="materi-attachment-info">
                        <div class="materi-attachment-name">Dokumen Pembelajaran</div>
                        <div style="font-size: 0.85rem; color: var(--text-secondary);">Silakan lihat atau unduh file materi untuk mulai belajar.</div>
                    </div>
                    <a href="<?php echo htmlspecialchars($materi['file_path']); ?>" target="_blank" class="btn btn-primary" style="padding: 10px 20px;"><i class="fas fa-download"></i> Unduh File</a>
                </div>

                <?php if($file_ext == 'pdf'): 
                    $proxy_url = "read_pdf.php?f=" . base64_encode($materi['file_path']);
                ?>
                <div style="width: 100%; height: 650px; border: 1px solid var(--border-color); border-radius: 8px; overflow: hidden; background-color: #f1f5f9;">
                    <iframe src="<?php echo $proxy_url; ?>#toolbar=0" width="100%" height="100%" style="border: none;"></iframe>
                </div>
                <?php endif; ?>

                <?php endif; ?>
            </div>
            
        </div>
    </div>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
