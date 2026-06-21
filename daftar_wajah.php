<?php
session_start();
require_once 'includes/db.php';

// Cek apakah sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['face_descriptor'])) {
    $face_descriptor = $_POST['face_descriptor'];
    
    if (empty($face_descriptor)) {
        $pesan = "<div style='background-color: #fee2e2; color: #ef4444; padding: 15px; border-radius: 8px; margin-bottom: 15px;'>Gagal memindai data wajah. Coba lagi.</div>";
    } else {
        $face_descriptor_escaped = $conn->real_escape_string($face_descriptor);
        $sql = "UPDATE users SET face_descriptor = '$face_descriptor_escaped' WHERE id = $user_id";
        
        if ($conn->query($sql) === TRUE) {
            $role = $_SESSION['role'];
            $dashboard_url = ($role == 'murid') ? 'dashboard_murid.php' : 'dashboard_guru.php';
            $pesan = "<div style='background-color: #d1fae5; color: #10b981; padding: 15px; border-radius: 8px; margin-bottom: 15px;'>Berhasil! Data wajah telah disimpan. Mengalihkan ke dashboard...</div>";
            $pesan .= "<script>setTimeout(() => { window.location.href = '$dashboard_url'; }, 2000);</script>";
        } else {
            $pesan = "<div style='background-color: #fee2e2; color: #ef4444; padding: 15px; border-radius: 8px; margin-bottom: 15px;'>Terjadi kesalahan server.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Wajah - Red Prison</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="topbar">
            <div></div>
            <div class="topbar-actions">
                <i class="fas fa-moon theme-toggle" style="cursor: pointer; font-size: 1.2rem; color: var(--text-secondary);"></i>
            </div>
        </div>

        <div class="content-area">
            <div class="page-header">
                <h1 class="page-title">Pendaftaran Wajah</h1>
                <p class="page-subtitle">Pindai wajah Anda agar dapat menggunakan fitur verifikasi absensi biometrik.</p>
            </div>

            <?php echo $pesan; ?>

            <div class="panel" style="max-width: 500px; margin: 0 auto; text-align: center; padding: 30px;">
                <h2 style="margin-bottom: 20px; font-size: 1.2rem;">Pindai Wajah Sekarang</h2>
                
                <div id="videoContainer" style="position: relative; display: inline-block; margin-bottom: 20px; width: 100%; overflow: hidden; border-radius: 8px;">
                    <video id="videoElement" width="320" height="240" autoplay muted style="display: none; border-radius: 8px; border: 2px solid var(--border-color); width: 100%; object-fit: cover;"></video>
                    <div class="face-guide-overlay" id="faceGuide" style="display: none;"></div>
                </div>
                
                <p id="faceStatus" style="font-size: 0.95rem; margin-bottom: 20px; color: var(--text-secondary);">Memuat model AI...</p>
                
                <form method="POST" action="">
                    <button type="button" id="btnStartCamera" class="btn" style="width: 100%; margin-bottom: 10px; background: var(--surface-color); border: 1px solid var(--border-color); color: var(--text-primary);" disabled><i class="fas fa-video"></i> Buka Kamera</button>
                    <button type="button" id="btnCapture" class="btn btn-primary" style="display:none; width: 100%; margin-bottom: 10px;"><i class="fas fa-camera"></i> Simpan Data Wajah</button>
                    <input type="hidden" name="face_descriptor" id="face_descriptor" required>
                    <button type="submit" id="btnSubmit" style="display: none;"></button>
                </form>
            </div>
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
                    statusText.innerHTML = '<span style="color: #10b981; font-weight:bold;"><i class="fas fa-spinner fa-spin"></i> Menyimpan...</span>';
                    btnCapture.style.display = 'none';
                    faceGuide.style.border = "3px solid #10b981";
                    // Stop camera
                    stream.getTracks().forEach(track => track.stop());
                    // Auto submit
                    btnSubmit.click();
                } else {
                    statusText.innerHTML = '<span style="color: #ef4444;"><i class="fas fa-times-circle"></i> Wajah tidak terdeteksi. Pastikan cahaya cukup.</span>';
                }
            });
        });
    </script>
    <script src="assets/js/script.js?v=<?= time(); ?>"></script>
</body>
</html>
