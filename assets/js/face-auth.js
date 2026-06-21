document.addEventListener('DOMContentLoaded', async () => {
    const video = document.getElementById('videoElement');
    const statusText = document.getElementById('faceStatus');
    const startBtn = document.getElementById('btnStartCamera');
    const absensiForm = document.getElementById('formAbsensiWajah');

    if (!video || !statusText || !startBtn) return;

    let labeledFaceDescriptors = null;
    let cameraStream = null;
    let recognitionInterval = null;

    statusText.innerText = "Memuat model AI...";

    try {
        // Load models from assets/models/
        await Promise.all([
            faceapi.nets.ssdMobilenetv1.loadFromUri('/assets/models'),
            faceapi.nets.faceLandmark68Net.loadFromUri('/assets/models'),
            faceapi.nets.faceRecognitionNet.loadFromUri('/assets/models')
        ]);
        statusText.innerText = "Model siap. Silakan klik Mulai Kamera.";
        startBtn.disabled = false;
        
        // Load the reference descriptor from PHP
        if (window.userFaceDescriptor) {
            const descriptorArray = new Float32Array(window.userFaceDescriptor);
            labeledFaceDescriptors = new faceapi.LabeledFaceDescriptors('User', [descriptorArray]);
        } else {
            throw new Error("Data wajah pengguna tidak ditemukan di sistem.");
        }
    } catch (e) {
        statusText.innerText = "Gagal memuat model atau data wajah: " + e.message;
        console.error(e);
    }

    startBtn.addEventListener('click', async () => {
        if (!labeledFaceDescriptors) {
            statusText.innerText = "Data wajah referensi (assets/img/wajah_saya.jpg) belum siap atau gagal dimuat.";
            return;
        }

        statusText.innerHTML = "Meminta izin kamera...<br><small>Harap posisikan wajah Anda di dalam bingkai oval</small>";
        startBtn.style.display = 'none';
        video.style.display = 'block';
        const faceGuide = document.getElementById('faceGuide');
        if (faceGuide) faceGuide.style.display = 'block';
        
        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({ video: {} });
            video.srcObject = cameraStream;
        } catch (err) {
            statusText.innerText = "Gagal mengakses kamera: " + err.message;
            startBtn.style.display = 'inline-block';
        }
    });

    video.addEventListener('play', () => {
        const canvas = faceapi.createCanvasFromMedia(video);
        canvas.style.position = 'absolute';
        canvas.style.top = '0';
        canvas.style.left = '0';
        canvas.style.zIndex = '5'; // Di atas video, di bawah overlay
        // Pastikan lebar canvas mengikuti lebar video (responsive)
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        canvas.style.objectFit = 'cover';
        document.getElementById('videoContainer').append(canvas);
        const displaySize = { width: video.width, height: video.height };
        faceapi.matchDimensions(canvas, displaySize);

        const faceMatcher = new faceapi.FaceMatcher(labeledFaceDescriptors, 0.6);
        statusText.innerText = "Sedang mendeteksi wajah...";
        const faceGuide = document.getElementById('faceGuide');

        recognitionInterval = setInterval(async () => {
            const detections = await faceapi.detectSingleFace(video).withFaceLandmarks().withFaceDescriptor();
            
            if (detections) {
                const box = detections.detection.box;
                const videoWidth = video.videoWidth || 320;
                const widthRatio = box.width / videoWidth;

                if (widthRatio < 0.25) {
                    statusText.innerHTML = '<span style="color: #F59E0B;"><i class="fas fa-exclamation-triangle"></i> Wajah terlalu jauh. Maju sedikit.</span>';
                } else if (widthRatio > 0.6) {
                    statusText.innerHTML = '<span style="color: #F59E0B;"><i class="fas fa-exclamation-triangle"></i> Wajah terlalu dekat. Mundur sedikit.</span>';
                } else {
                    // Posisi wajah pas, lakukan pencocokan
                    statusText.innerText = "Menganalisis wajah...";
                    const resizedDetections = faceapi.resizeResults(detections, displaySize);
                    canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                    faceapi.draw.drawDetections(canvas, resizedDetections);

                    // Find best match
                    const bestMatch = faceMatcher.findBestMatch(detections.descriptor);
                    
                    if (bestMatch.label === 'User' && bestMatch.distance < 0.6) {
                        statusText.innerHTML = '<span style="color: #10b981; font-weight: bold;"><i class="fas fa-check-circle"></i> Wajah dikenali! Sedang mencatat absensi...</span>';
                        if (faceGuide) faceGuide.style.border = "3px solid #10b981";
                        clearInterval(recognitionInterval);
                        
                        const form = document.getElementById('formAbsensiWajah');
                        if (form) {
                            form.submit();
                        }
                    } else {
                        statusText.innerHTML = `<span style="color: #ef4444;"><i class="fas fa-times-circle"></i> Wajah tidak cocok (Dist: ${bestMatch.distance.toFixed(2)})</span>`;
                    }
                }
            } else {
                statusText.innerHTML = '<span style="color: var(--text-secondary);">Wajah tidak terdeteksi di kamera...</span>';
                canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
            }
        }, 500); // Check every 500ms
    });

});
