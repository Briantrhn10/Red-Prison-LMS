<?php
require 'includes/db.php';
$res = $conn->query("SELECT id, role, nip_nis, nama, password FROM users");
while($r = $res->fetch_assoc()) {
    echo $r['role'] . " - " . $r['nama'] . " (NIS/NIP: " . $r['nip_nis'] . ") | ID: " . $r['id'] . "\n";
}
?>
