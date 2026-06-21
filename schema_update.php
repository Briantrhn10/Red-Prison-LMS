<?php
require 'includes/db.php';
$conn->query("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'guru', 'murid') NOT NULL");
echo $conn->error ? 'Error: '.$conn->error : 'Success';
