<?php
require_once 'config/database.php';
if (!isset($_SESSION['id_user'])) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$stmt = $pdo->prepare("SELECT b.nama_file, s.id_user FROM berkas b
    JOIN pendaftaran p ON b.id_pendaftaran = p.id_pendaftaran
    JOIN siswa s ON p.id_siswa = s.id_siswa
    WHERE b.id_berkas = ?");
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$b = $stmt->fetch();

$boleh = $b && ($_SESSION['role'] == 'admin' || $b['id_user'] == $_SESSION['id_user']);
$path = $b ? __DIR__ . '/uploads/' . $b['nama_file'] : '';
if (!$boleh || !file_exists($path)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
header('Content-Type: ' . mime_content_type($path));
readfile($path);
