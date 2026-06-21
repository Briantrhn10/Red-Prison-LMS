<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$user_id = (int)$_SESSION['user_id'];

if (isset($_POST['action']) && $_POST['action'] == 'read_all') {
    $conn->query("UPDATE notifikasi SET is_read=1 WHERE user_id=$user_id AND is_read=0");
    echo json_encode(['status' => 'success']);
} else if (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
    $conn->query("UPDATE notifikasi SET is_read=1 WHERE id=$id AND user_id=$user_id");
    echo json_encode(['status' => 'success']);
}
?>
