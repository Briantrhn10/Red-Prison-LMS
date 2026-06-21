<?php
$objects = [];

$objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
$objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
$objects[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>";
$objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

$stream = "BT /F1 20 Tf 50 700 Td (Ini adalah Dokumen Contoh Materi Pelajaran) Tj\n" .
"0 -30 Td (Aplikasi Sistem Absensi Red Prison) Tj ET";
$objects[5] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";

$pdf = "%PDF-1.4\n";
$offsets = [];

foreach ($objects as $id => $content) {
    $offsets[$id] = strlen($pdf);
    $pdf .= "$id 0 obj\n$content\nendobj\n";
}

$xref_pos = strlen($pdf);
$pdf .= "xref\n0 6\n";
$pdf .= "0000000000 65535 f \n";
for ($i = 1; $i <= 5; $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
}

$pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref_pos\n%%EOF\n";

file_put_contents('uploads/materi/contoh_materi.pdf', $pdf);
echo "PDF dengan tulisan berhasil di-generate!";
?>
