<?php
$host = 'localhost';
$user = 'root';
$pass = ''; // Sesuaikan dengan password MySQL Anda
$dbname = 'db_red_prison';

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}

function get_avatar_html($nama, $foto_profil, $style = "") {
    if (!empty($foto_profil) && file_exists($foto_profil)) {
        return "<img src='$foto_profil' alt='Avatar' class='user-avatar' style='object-fit: cover; border-radius: 50%; $style'>";
    } else {
        return "<div class='user-avatar' style='display: flex; align-items: center; justify-content: center; $style'>" . substr(htmlspecialchars($nama), 0, 1) . "</div>";
    }
}
?>
