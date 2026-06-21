<?php
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Red Prison</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-user-shield"></i></div>
                Red Prison
            </div>
            <h2 style="text-align: center; margin-bottom: 8px;">Lupa Password?</h2>
            
            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 20px; border-radius: 8px; margin-bottom: 24px; text-align: center;">
                <i class="fas fa-info-circle" style="font-size: 2rem; color: var(--primary-color); margin-bottom: 15px; display: block;"></i>
                <h3 style="font-size: 1.1rem; color: var(--text-primary); margin-bottom: 10px;">Hubungi Administrator</h3>
                <p style="font-size: 0.9rem; color: var(--text-secondary); line-height: 1.5;">
                    Demi keamanan akun dan integritas data sekolah, fitur atur ulang password otomatis <b>dinonaktifkan</b>. <br><br>
                    Silakan hubungi <b>Admin Sekolah</b> atau <b>Wali Kelas</b> Anda untuk meminta pengaturan ulang (Reset) password.
                </p>
            </div>
            
            <div style="background-color: #eff6ff; color: #1d4ed8; padding: 12px; border-radius: 8px; margin-bottom: 24px; font-size: 0.85rem; border: 1px solid #bfdbfe;">
                <i class="fas fa-lightbulb" style="margin-right: 5px;"></i>
                <b>Bagi Admin:</b> Anda dapat mereset password pengguna melalui menu <i>"Edit Data Murid"</i> atau <i>"Kelola Data Guru"</i> di Dashboard Anda.
            </div>

            <a href="login.php" class="btn btn-primary" style="width: 100%; display: block; text-align: center; text-decoration: none;">Kembali ke Halaman Login</a>
        </div>
    </div>
</body>
</html>
