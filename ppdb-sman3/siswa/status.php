<?php
require_once '../config/database.php';
wajib_login('siswa');
$judul = 'Status Pendaftaran';
$set = ambil_pengaturan($pdo);

$stmt = $pdo->prepare("SELECT p.*, j.nama_jurusan FROM pendaftaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa
    JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE s.id_user = ? AND p.tahun_ajaran = ?");
$stmt->execute([$_SESSION['id_user'], $set['tahun_ajaran']]);
$daftar = $stmt->fetch();

$riwayat = [];
if ($daftar) {
    $r = $pdo->prepare("SELECT * FROM riwayat_status WHERE id_pendaftaran = ? ORDER BY id_riwayat DESC");
    $r->execute([$daftar['id_pendaftaran']]);
    $riwayat = $r->fetchAll();
}
include '../includes/header.php';
?>
<h3>Status Pendaftaran</h3>
<?php if (!$daftar): ?>
  <div class="alert alert-warning">Kamu belum mengirim pendaftaran. <a href="pendaftaran.php">Daftar di sini</a>.</div>
<?php else: ?>
  <div class="card card-body mb-3">
    <p class="mb-1">No. Pendaftaran: <b><?= e($daftar['no_pendaftaran']) ?></b></p>
    <p class="mb-1">Jurusan: <?= e($daftar['nama_jurusan']) ?></p>
    <p class="mb-0">Status: <?= badge(status_tampil($daftar['status'], $set)) ?></p>
  </div>
  <h5>Riwayat</h5>
  <table class="table bg-white">
    <tr><th>Tanggal</th><th>Status</th><th>Catatan</th></tr>
    <?php foreach ($riwayat as $h):
        // hasil akhir disembunyikan sampai pengumuman dibuka
        if (($h['status_baru'] == 'Diterima' || $h['status_baru'] == 'Ditolak') && !$set['pengumuman_dibuka']) continue; ?>
      <tr><td><?= e($h['tanggal_perubahan']) ?></td><td><?= badge($h['status_baru']) ?></td><td><?= e($h['catatan']) ?></td></tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
