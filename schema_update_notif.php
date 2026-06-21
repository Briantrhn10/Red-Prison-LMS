<?php
require_once 'includes/db.php';

$sql = "CREATE TABLE IF NOT EXISTS notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pesan VARCHAR(255) NOT NULL,
    link_url VARCHAR(255) NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "Tabel notifikasi berhasil dibuat atau sudah ada.\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}
?>
