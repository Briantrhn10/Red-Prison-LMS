<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: dashboard_guru.php");
    } else {
        header("Location: dashboard_murid.php");
    }
} else {
    header("Location: login.php");
}
exit;
?>
