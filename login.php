<?php
session_start();
require_once 'includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin' || $_SESSION['role'] == 'guru') {
        header("Location: dashboard_guru.php");
    } else {
        header("Location: dashboard_murid.php");
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email_nip = $conn->real_escape_string($_POST['email_nip']);
    $password = $_POST['password'];
    
    // Check user by email or nip_nis
    $query = "SELECT * FROM users WHERE email='$email_nip' OR nip_nis='$email_nip'";
    $result = $conn->query($query);
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            // Setup Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['foto_profil'] = $user['foto_profil'];
            
            // Redirect based on role
            if ($user['role'] == 'admin' || $user['role'] == 'guru') {
                header("Location: dashboard_guru.php");
            } else {
                header("Location: dashboard_murid.php");
            }
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Akun tidak ditemukan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Absensi</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-school"></i></div>
                Red Prison
            </div>
            <h2 style="text-align: center; margin-bottom: 8px;">Selamat Datang</h2>
            <p style="text-align: center; color: var(--text-secondary); margin-bottom: 24px;">Silakan login ke akun Anda</p>
            
            <?php if ($error): ?>
                <div style="background-color: #fee2e2; color: #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Email atau NIP/NIS</label>
                    <input type="text" name="email_nip" class="form-control" required placeholder="Masukkan Email / NIP / NIS">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Masukkan Password">
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; font-size: 0.85rem;">
                    <label style="display: flex; align-items: center; gap: 8px; font-weight: normal; cursor: pointer;">
                        <input type="checkbox"> Ingat Saya
                    </label>
                    <a href="forgot_password.php" style="color: var(--primary-color); text-decoration: none;">Lupa Password?</a>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>
            <p style="text-align: center; margin-top: 24px; font-size: 0.9rem; color: var(--text-secondary);">
                Belum punya akun? <a href="register.php" style="color: var(--primary-color); text-decoration: none; font-weight: 500;">Daftar sekarang</a>
            </p>
        </div>
    </div>
</body>
</html>
