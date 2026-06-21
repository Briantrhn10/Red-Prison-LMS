<?php
require_once 'includes/db.php';

echo "Mengubah tabel absensi...\n";

// Mengubah kelas_mapel_id menjadi boleh NULL
$sql = "ALTER TABLE absensi MODIFY kelas_mapel_id INT NULL";

if ($conn->query($sql) === TRUE) {
    echo "Tabel absensi berhasil di-alter.\n";
} else {
    echo "Gagal alter tabel: " . $conn->error . "\n";
}
?>
