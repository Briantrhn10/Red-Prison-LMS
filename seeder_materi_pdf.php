<?php
require_once 'includes/db.php';

// Pastikan direktori ada
if (!is_dir('uploads/materi')) {
    mkdir('uploads/materi', 0777, true);
}

// Minimal PDF Content
$pdf_content = "%PDF-1.4\n" .
"1 0 obj\n" .
"<< /Type /Catalog /Pages 2 0 R >>\n" .
"endobj\n" .
"2 0 obj\n" .
"<< /Type /Pages /Kids [3 0 R] /Count 1 >>\n" .
"endobj\n" .
"3 0 obj\n" .
"<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >>\n" .
"endobj\n" .
"4 0 obj\n" .
"<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\n" .
"endobj\n" .
"5 0 obj\n" .
"<< /Length 85 >>\n" .
"stream\n" .
"BT /F1 24 Tf 100 700 Td (Ini adalah dokumen Contoh Materi.) Tj\n" .
"0 -30 Td (Dapat digunakan oleh semua mapel.) Tj ET\n" .
"endstream\n" .
"endobj\n" .
"xref\n" .
"0 6\n" .
"0000000000 65535 f \n" .
"0000000009 00000 n \n" .
"0000000058 00000 n \n" .
"0000000115 00000 n \n" .
"0000000244 00000 n \n" .
"0000000332 00000 n \n" .
"trailer\n" .
"<< /Size 6 /Root 1 0 R >>\n" .
"startxref\n" .
"468\n" .
"%%EOF";

$file_path = 'uploads/materi/contoh_materi.pdf';
file_put_contents($file_path, $pdf_content);

echo "File PDF berhasil dibuat di $file_path\n";

// Update database
$sql = "UPDATE materi SET file_path='$file_path'";
if ($conn->query($sql) === TRUE) {
    echo "Berhasil mengupdate seluruh record di tabel materi dengan contoh PDF ini.\n";
} else {
    echo "Error updating database: " . $conn->error . "\n";
}
?>
