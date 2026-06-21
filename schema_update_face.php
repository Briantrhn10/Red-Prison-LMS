<?php
require_once 'includes/db.php';

$sql = "ALTER TABLE users ADD COLUMN face_descriptor TEXT DEFAULT NULL";
if ($conn->query($sql) === TRUE) {
    echo "Column face_descriptor added successfully.";
} else {
    echo "Error: " . $conn->error;
}
?>
