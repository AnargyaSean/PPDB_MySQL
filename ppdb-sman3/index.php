<?php
require_once 'config/database.php';
$judul = 'Beranda';
$set = ambil_pengaturan($pdo);
$daftar_jurusan = $pdo->query("SELECT * FROM jurusan WHERE aktif = 1")->fetchAll();
include 'includes/header.php';
?>
<div class="hero text-center mb-4">
  <h1>PPDB Online SMA Negeri 3 Denpasar</h1>
  <p class="lead">Tahun Ajaran <?= e($set['tahun_ajaran']) ?></p>
  <a href="auth/register.php" class="btn btn-light btn-lg">Daftar Sekarang</a>
  <a href="auth/login.php" class="btn btn-outline-light btn-lg">Login</a>
</div>

<h3 id="jurusan">Program Peminatan</h3>
<div class="row mb-4">
  <?php foreach ($daftar_jurusan as $j): ?>
    <div class="col-md-4 mb-3">
      <div class="card h-100"><div class="card-body">
        <h5><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></h5>
        <p><?= e($j['deskripsi']) ?></p>
        <small class="text-muted">Kuota: <?= e($j['kuota']) ?> siswa</small>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>

<h3 id="persyaratan">Persyaratan</h3>
<ul>
  <li>Lulusan SMP/MTs</li>
  <li>Kartu Keluarga (KK)</li>
  <li>Akta Kelahiran</li>
  <li>Rapor</li>
  <li>Pas Foto</li>
</ul>
<p class="text-muted">Format berkas JPG, JPEG, PNG, atau PDF, maksimal 2 MB per file.</p>

<h3 id="jadwal">Jadwal PPDB</h3>
<table class="table table-bordered bg-white w-auto">
  <tr><td>Pendaftaran dibuka</td><td><?= date('d-m-Y', strtotime($set['tanggal_buka'])) ?></td></tr>
  <tr><td>Pendaftaran ditutup</td><td><?= date('d-m-Y', strtotime($set['tanggal_tutup'])) ?></td></tr>
  <tr><td>Pengumuman hasil</td><td><?= date('d-m-Y', strtotime($set['tanggal_pengumuman'])) ?></td></tr>
</table>
<?php include 'includes/footer.php'; ?>
