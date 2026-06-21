<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? 'murid';
$nama_user = $_SESSION['nama'] ?? 'User';
$foto_profil = $_SESSION['foto_profil'] ?? null;
?>
<script>
    // Mencegah FOUC (Flash of Unstyled Content) saat transisi sidebar
    if (localStorage.getItem('sidebar-collapsed') === 'true') {
        document.body.classList.add('sidebar-collapsed');
    }
    // Disable transisi sementara sampai halaman selesai dimuat sepenuhnya
    document.body.classList.add('no-transition');
    window.addEventListener('load', () => {
        setTimeout(() => document.body.classList.remove('no-transition'), 100);
    });
</script>
<div class="sidebar">
    <div class="sidebar-header">
        <h2>
            <div class="logo-icon" <?php echo $role == 'admin' ? 'style="background-color: var(--secondary-color);"' : ''; ?>>
                <i class="fas <?php echo $role == 'admin' ? 'fa-graduation-cap' : 'fa-school'; ?>"></i>
            </div> 
            <?php echo $role == 'admin' ? 'Red Admin' : 'Red Prison'; ?>
        </h2>
    </div>
    <div class="sidebar-menu">
        <div class="menu-section">Menu Utama</div>
        <?php if ($role == 'admin'): ?>
            <a href="dashboard_guru.php" class="menu-item <?php echo $current_page == 'dashboard_guru.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard Admin</a>
            <a href="materi_guru.php" class="menu-item <?php echo $current_page == 'materi_guru.php' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Semua Materi</a>
            <a href="tugas_guru.php" class="menu-item <?php echo $current_page == 'tugas_guru.php' ? 'active' : ''; ?>"><i class="fas fa-tasks"></i> Semua Tugas</a>
            <a href="absensi_guru.php" class="menu-item <?php echo $current_page == 'absensi_guru.php' ? 'active' : ''; ?>"><i class="fas fa-clipboard-list"></i> Absensi Kelas</a>
            <a href="absensi_staf.php" class="menu-item <?php echo $current_page == 'absensi_staf.php' ? 'active' : ''; ?>"><i class="fas fa-user-clock"></i> Rekap Absensi Staf</a>
            
            <div class="menu-section" style="margin-top: 24px;">Administrasi Sekolah</div>
            <a href="guru_list.php" class="menu-item <?php echo $current_page == 'guru_list.php' ? 'active' : ''; ?>"><i class="fas fa-chalkboard-teacher"></i> Kelola Data Guru</a>
            <a href="murid_list.php" class="menu-item <?php echo $current_page == 'murid_list.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Daftar Semua Siswa</a>
            <a href="kelola_kelas.php" class="menu-item <?php echo $current_page == 'kelola_kelas.php' ? 'active' : ''; ?>"><i class="fas fa-chalkboard"></i> Kelola Kelas</a>
            <a href="jadwal_pelajaran.php" class="menu-item <?php echo $current_page == 'jadwal_pelajaran.php' ? 'active' : ''; ?>"><i class="fas fa-calendar-alt"></i> Jadwal Pelajaran</a>
            <a href="admin_pengumuman.php" class="menu-item <?php echo $current_page == 'admin_pengumuman.php' ? 'active' : ''; ?>"><i class="fas fa-bullhorn"></i> Broadcast Pengumuman</a>
            
        <?php elseif ($role == 'guru'): ?>
            <a href="dashboard_guru.php" class="menu-item <?php echo $current_page == 'dashboard_guru.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard Guru</a>
            <a href="materi_guru.php" class="menu-item <?php echo $current_page == 'materi_guru.php' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Kelola Materi</a>
            <a href="tugas_guru.php" class="menu-item <?php echo $current_page == 'tugas_guru.php' ? 'active' : ''; ?>"><i class="fas fa-tasks"></i> Kelola Tugas & Nilai</a>
            <a href="absensi_guru.php" class="menu-item <?php echo $current_page == 'absensi_guru.php' ? 'active' : ''; ?>"><i class="fas fa-clipboard-list"></i> Data Absensi</a>
            
            <div class="menu-section" style="margin-top: 24px;">Administrasi Kelas</div>
            <a href="murid_list.php" class="menu-item <?php echo $current_page == 'murid_list.php' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Daftar Siswa Saya</a>
            
        <?php else: ?>
            <a href="dashboard_murid.php" class="menu-item <?php echo $current_page == 'dashboard_murid.php' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Dashboard</a>
            <a href="materi_murid.php" class="menu-item <?php echo $current_page == 'materi_murid.php' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Materi Pelajaran</a>
            <a href="tugas_murid.php" class="menu-item <?php echo $current_page == 'tugas_murid.php' ? 'active' : ''; ?>"><i class="fas fa-tasks"></i> Tugas & Ujian</a>
            <a href="nilai_murid.php" class="menu-item <?php echo $current_page == 'nilai_murid.php' ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Rapor / Nilai</a>
        <?php endif; ?>
        
        <div class="menu-section" style="margin-top: 24px;">Pengaturan</div>
        <a href="profil.php" class="menu-item <?php echo $current_page == 'profil.php' ? 'active' : ''; ?>"><i class="fas <?php echo ($role == 'admin' || $role == 'guru') ? 'fa-cog' : 'fa-user-cog'; ?>"></i> Pengaturan Akun</a>
    </div>
    <div class="sidebar-footer">
        <div style="display: flex; align-items: center; justify-content: center;">
            <?php 
            if (function_exists('get_avatar_html')) {
                echo get_avatar_html($nama_user, $foto_profil, 'background-color: var(--primary-color); width: 40px; height: 40px;'); 
            } elseif (function_exists('render_avatar')) {
                echo render_avatar($nama_user, $foto_profil, 40);
            }
            ?>
        </div>
        <div class="user-info" style="margin-left: 10px;">
            <span class="user-name"><?php echo htmlspecialchars($nama_user); ?></span>
            <span class="user-role"><?php echo ucfirst($role); ?></span>
        </div>
        <a href="logout.php" style="color: var(--text-secondary); margin-left: auto;" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</div>
<script src="assets/js/notifications.js?v=<?= time(); ?>"></script>
