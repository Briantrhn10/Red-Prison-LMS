<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak.");
}

if (isset($_GET['f'])) {
    $file = base64_decode($_GET['f']);
    
    // Keamanan: pastikan file berada di dalam folder uploads/materi
    if (strpos($file, 'uploads/materi/') === 0 && file_exists($file)) {
        header("Content-type: application/pdf");
        header("Content-Disposition: inline");
        header("Cache-Control: public, must-revalidate, max-age=0");
        header("Pragma: public");
        header("Content-Length: " . filesize($file));
        ob_clean();
        flush();
        readfile($file);
        exit;
    }
}
echo "File tidak ditemukan.";
?>
