<?php
require_once 'config/database.php';

if (!isset($_SESSION['id_user'])) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$stmt = $pdo->prepare("
    SELECT b.nama_file, s.id_user
    FROM berkas b
    JOIN pendaftaran p ON b.id_pendaftaran = p.id_pendaftaran
    JOIN siswa s ON p.id_siswa = s.id_siswa
    WHERE b.id_berkas = ?
");
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$berkas = $stmt->fetch();

$bolehMembuka = $berkas && (
    $_SESSION['role'] === 'admin' ||
    (int) $berkas['id_user'] === (int) $_SESSION['id_user']
);

$lokasiFile = $berkas
    ? __DIR__ . '/uploads/' . basename($berkas['nama_file'])
    : '';

if (!$bolehMembuka || !is_file($lokasiFile)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$mime = mime_content_type($lokasiFile);
$mimeBoleh = ['image/jpeg', 'image/png', 'application/pdf'];

if (!in_array($mime, $mimeBoleh, true)) {
    http_response_code(415);
    exit('Format berkas tidak didukung.');
}

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline');
header('Content-Length: ' . filesize($lokasiFile));

readfile($lokasiFile);