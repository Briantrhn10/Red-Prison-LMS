<?php
session_start();
require_once 'includes/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $conn->real_escape_string($_POST['nama']);
    $nip_nis = $conn->real_escape_string($_POST['nip_nis']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role']; // 'admin' atau 'murid'
    
    $face_descriptor = $_POST['face_descriptor'] ?? '';
    
    if (empty($face_descriptor)) {
        $error = "Data wajah belum dipindai!";
    } else {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Check if email or nip_nis exists
        $check_query = "SELECT * FROM users WHERE email='$email' OR nip_nis='$nip_nis'";
        $result = $conn->query($check_query);
        
        if ($result->num_rows > 0) {
            $error = "Email atau NIP/NIS sudah terdaftar!";
        } else {
            $face_descriptor_escaped = $conn->real_escape_string($face_descriptor);
            $sql = "INSERT INTO users (role, nip_nis, nama, email, password, face_descriptor) VALUES ('$role', '$nip_nis', '$nama', '$email', '$hashed_password', '$face_descriptor_escaped')";
            if ($conn->query($sql) === TRUE) {
                $success = "Pendaftaran berhasil! Silakan login.";
            } else {
                $error = "Terjadi kesalahan: " . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Sistem Absensi</title>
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
            <h2 style="text-align: center; margin-bottom: 20px;">Pendaftaran Akun</h2>
            
            <?php if ($error): ?>
                <div style="background-color: #fee2e2; color: #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="background-color: #d1fae5; color: #10b981; padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Peran (Role)</label>
                    <select name="role" class="form-control" required>
                        <option value="murid">Murid</option>
                        <option value="admin">Guru / Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" required placeholder="Masukkan nama lengkap">
                </div>
                <div class="form-group">
                    <label>NIP / NIS</label>
                    <input type="text" name="nip_nis" class="form-control" required placeholder="Masukkan NIP atau NIS">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@email.com">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                </div>
                <div class="form-group" style="text-align: center;">
                    <label>Pendaftaran Wajah (Wajib)</label>
                    <div id="videoContainer" style="position: relative; display: inline-block; margin-bottom: 10px; width: 100%; overflow: hidden; border-radius: 8px;">
                        <video id="videoElement" width="320" height="240" autoplay muted style="display: none; border-radius: 8px; border: 2px solid var(--border-color); width: 100%; object-fit: cover;"></video>
                        <div class="face-guide-overlay" id="faceGuide" style="display: none;"></div>
                    </div>
                    <p id="faceStatus" style="font-size: 0.85rem; margin-bottom: 10px; color: var(--text-secondary);">Memuat model AI...</p>
                    <button type="button" id="btnStartCamera" class="btn" style="width: 100%; margin-bottom: 10px; background: var(--surface-color); border: 1px solid var(--border-color); color: var(--text-primary);" disabled><i class="fas fa-video"></i> Buka Kamera</button>
                    <button type="button" id="btnCapture" class="btn btn-primary" style="display:none; width: 100%; margin-bottom: 10px;"><i class="fas fa-camera"></i> Pindai Wajah</button>
                    <input type="hidden" name="face_descriptor" id="face_descriptor" required>
                </div>
                <button type="submit" id="btnSubmit" class="btn btn-primary" style="width: 100%; margin-top: 10px;" disabled>Daftar Sekarang</button>
            </form>
            <p style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: var(--text-secondary);">
                Sudah punya akun? <a href="login.php" style="color: var(--primary-color); text-decoration: none; font-weight: 500;">Login di sini</a>
            </p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const video = document.getElementById('videoElement');
            const statusText = document.getElementById('faceStatus');
            const btnStart = document.getElementById('btnStartCamera');
            const btnCapture = document.getElementById('btnCapture');
            const inputDescriptor = document.getElementById('face_descriptor');
            const btnSubmit = document.getElementById('btnSubmit');

            const faceGuide = document.getElementById('faceGuide');

            try {
                await Promise.all([
                    faceapi.nets.ssdMobilenetv1.loadFromUri('/assets/models'),
                    faceapi.nets.faceLandmark68Net.loadFromUri('/assets/models'),
                    faceapi.nets.faceRecognitionNet.loadFromUri('/assets/models')
                ]);
                statusText.innerText = "Kamera siap. Silakan klik Buka Kamera.";
                btnStart.disabled = false;
            } catch(e) {
                statusText.innerText = "Gagal memuat AI. Pastikan folder assets/models/ ada.";
            }

            let stream = null;
            btnStart.addEventListener('click', async () => {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: {} });
                    video.srcObject = stream;
                    video.style.display = 'block';
                    faceGuide.style.display = 'block';
                    btnStart.style.display = 'none';
                    btnCapture.style.display = 'block';
                    statusText.innerHTML = "Posisikan wajah Anda tepat di dalam bingkai oval.<br><small>Harap lepas kacamata/masker untuk hasil terbaik.</small>";
                } catch(err) {
                    statusText.innerText = "Akses kamera ditolak.";
                }
            });

            btnCapture.addEventListener('click', async () => {
                statusText.innerText = "Menganalisis jarak dan posisi...";
                const detections = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();
                if (detections) {
                    const box = detections.detection.box;
                    const videoWidth = video.videoWidth || 320;
                    const widthRatio = box.width / videoWidth;

                    if (widthRatio < 0.25) {
                        statusText.innerHTML = '<span style="color: #F59E0B;"><i class="fas fa-exclamation-triangle"></i> Wajah terlalu jauh. Maju sedikit.</span>';
                        return;
                    }
                    if (widthRatio > 0.6) {
                        statusText.innerHTML = '<span style="color: #F59E0B;"><i class="fas fa-exclamation-triangle"></i> Wajah terlalu dekat. Mundur sedikit.</span>';
                        return;
                    }

                    inputDescriptor.value = JSON.stringify(Array.from(detections.descriptor));
                    statusText.innerHTML = '<span style="color: #10b981; font-weight:bold;"><i class="fas fa-check-circle"></i> Wajah berhasil dipindai dengan sempurna!</span>';
                    btnCapture.style.display = 'none';
                    faceGuide.style.border = "3px solid #10b981"; // Success border
                    btnSubmit.disabled = false;
                    // Stop camera
                    stream.getTracks().forEach(track => track.stop());
                } else {
                    statusText.innerHTML = '<span style="color: #ef4444;"><i class="fas fa-times-circle"></i> Wajah tidak terdeteksi. Pastikan cahaya cukup.</span>';
                }
            });
        });
    </script>
</body>
</html>
