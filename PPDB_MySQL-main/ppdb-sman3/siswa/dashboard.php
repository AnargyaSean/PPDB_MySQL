<?php
require_once '../config/database.php';
wajib_login('siswa');
$judul = 'Dashboard Siswa';
$set = ambil_pengaturan($pdo);

$stmt = $pdo->prepare("SELECT p.*, j.nama_jurusan FROM pendaftaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa
    JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE s.id_user = ? AND p.tahun_ajaran = ?");
$stmt->execute([$_SESSION['id_user'], $set['tahun_ajaran']]);
$daftar = $stmt->fetch();
include '../includes/header.php';
?>
<h3>Halo, <?= e($_SESSION['nama']) ?></h3>
<?php if ($set['pengumuman_dibuka']): ?>
  <div class="alert alert-success">Hasil seleksi sudah diumumkan. <a href="pengumuman.php">Lihat pengumuman</a>.</div>
<?php endif; ?>
<div class="row">
  <div class="col-md-6 mb-3"><div class="card card-body">
    <h5>Data Pendaftaran</h5>
    <?php if ($daftar): ?>
      <p class="mb-1">No. Pendaftaran: <b><?= e($daftar['no_pendaftaran']) ?></b></p>
      <p class="mb-1">Jurusan pilihan: <?= e($daftar['nama_jurusan']) ?></p>
      <p class="mb-0">Status: <?= badge(status_tampil($daftar['status'], $set)) ?></p>
    <?php else: ?>
      <p class="mb-0">Belum mendaftar. Mulai dari <a href="biodata.php">mengisi biodata</a>.</p>
    <?php endif; ?>
  </div></div>
  <div class="col-md-6 mb-3"><div class="card card-body">
    <h5>Jadwal PPDB <?= e($set['tahun_ajaran']) ?></h5>
    <p class="mb-1">Dibuka: <?= date('d-m-Y', strtotime($set['tanggal_buka'])) ?></p>
    <p class="mb-1">Ditutup: <?= date('d-m-Y', strtotime($set['tanggal_tutup'])) ?></p>
    <p class="mb-0">Pengumuman: <?= date('d-m-Y', strtotime($set['tanggal_pengumuman'])) ?></p>
  </div></div>
</div>
<?php include '../includes/footer.php'; ?>
