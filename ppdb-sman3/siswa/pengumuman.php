<?php
require_once '../config/database.php';
wajib_login('siswa');
$judul = 'Pengumuman';
$set = ambil_pengaturan($pdo);

$stmt = $pdo->prepare("SELECT p.*, s.nama_lengkap, j.nama_jurusan FROM pendaftaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa
    JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE s.id_user = ? AND p.tahun_ajaran = ?");
$stmt->execute([$_SESSION['id_user'], $set['tahun_ajaran']]);
$daftar = $stmt->fetch();
include '../includes/header.php';
?>
<h3>Pengumuman Hasil Seleksi</h3>
<?php if (!$daftar): ?>
  <div class="alert alert-warning">Kamu belum mendaftar.</div>
<?php elseif (!$set['pengumuman_dibuka']): ?>
  <div class="alert alert-info">Hasil seleksi belum diumumkan. Jadwal pengumuman: <?= date('d-m-Y', strtotime($set['tanggal_pengumuman'])) ?>.</div>
<?php else: ?>
  <table class="table bg-white">
    <tr><th>No. Pendaftaran</th><th>Nama</th><th>Jurusan</th><th>Status</th><th>Tanggal Pengumuman</th></tr>
    <tr>
      <td><?= e($daftar['no_pendaftaran']) ?></td>
      <td><?= e($daftar['nama_lengkap']) ?></td>
      <td><?= e($daftar['nama_jurusan']) ?></td>
      <td><?= badge($daftar['status']) ?></td>
      <td><?= date('d-m-Y', strtotime($set['tanggal_pengumuman'])) ?></td>
    </tr>
  </table>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
