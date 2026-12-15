<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Dashboard Admin';
$set = ambil_pengaturan($pdo);

// hitung jumlah per status untuk tahun ajaran aktif
$hitung = ['Menunggu' => 0, 'Diverifikasi' => 0, 'Diterima' => 0, 'Ditolak' => 0];
$q = $pdo->prepare("SELECT status, COUNT(*) AS jml FROM pendaftaran WHERE tahun_ajaran = ? GROUP BY status");
$q->execute([$set['tahun_ajaran']]);
foreach ($q->fetchAll() as $r) $hitung[$r['status']] = $r['jml'];
$total = array_sum($hitung);

$per_jurusan = $pdo->prepare("SELECT j.kode_jurusan, j.nama_jurusan, j.kuota,
    COUNT(p.id_pendaftaran) AS pendaftar,
    SUM(p.status = 'Diterima') AS diterima
    FROM jurusan j LEFT JOIN pendaftaran p ON p.id_jurusan = j.id_jurusan AND p.tahun_ajaran = ?
    GROUP BY j.id_jurusan");
$per_jurusan->execute([$set['tahun_ajaran']]);
include '../includes/header.php';
?>
<h3>Dashboard Admin - TA <?= e($set['tahun_ajaran']) ?></h3>
<div class="row mb-4">
  <div class="col-6 col-md-3 mb-2"><div class="card card-body text-center"><h2><?= $total ?></h2>Total Pendaftar</div></div>
  <div class="col-6 col-md-3 mb-2"><div class="card card-body text-center"><h2><?= $hitung['Menunggu'] ?></h2>Menunggu</div></div>
  <div class="col-6 col-md-3 mb-2"><div class="card card-body text-center"><h2><?= $hitung['Diterima'] ?></h2>Diterima</div></div>
  <div class="col-6 col-md-3 mb-2"><div class="card card-body text-center"><h2><?= $hitung['Ditolak'] ?></h2>Ditolak</div></div>
</div>
<h5>Pendaftar per Jurusan</h5>
<table class="table bg-white">
  <tr><th>Jurusan</th><th>Kuota</th><th>Pendaftar</th><th>Diterima</th></tr>
  <?php foreach ($per_jurusan->fetchAll() as $j): ?>
    <tr><td><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></td><td><?= $j['kuota'] ?></td><td><?= $j['pendaftar'] ?></td><td><?= (int) $j['diterima'] ?></td></tr>
  <?php endforeach; ?>
</table>
<?php include '../includes/footer.php'; ?>
