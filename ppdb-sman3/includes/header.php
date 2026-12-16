<?php $role = $_SESSION['role'] ?? ''; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'PPDB') ?> - SMA Negeri 3 Denpasar</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="<?= BASE_URL ?>index.php">PPDB SMAN 3 Denpasar</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav ms-auto">
        <?php if ($role == 'siswa'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>siswa/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>siswa/biodata.php">Biodata</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>siswa/pendaftaran.php">Pendaftaran</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>siswa/upload_berkas.php">Berkas</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>siswa/status.php">Status</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>siswa/pengumuman.php">Pengumuman</a></li>
        <?php elseif ($role == 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/dashboard.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/siswa.php">Data Siswa</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/jurusan.php">Jurusan</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/pendaftaran.php">Pendaftaran</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/verifikasi.php">Verifikasi</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/seleksi.php">Seleksi</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/laporan.php">Laporan</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>admin/pengaturan.php">Pengaturan</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php#jurusan">Jurusan</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php#persyaratan">Persyaratan</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php#jadwal">Jadwal</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>auth/register.php">Registrasi</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>auth/login.php">Login</a></li>
        <?php endif; ?>
        <?php if ($role): ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>auth/logout.php">Logout (<?= e($_SESSION['nama']) ?>)</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container my-4">
<?php
if (isset($_SESSION['pesan'])) {
    echo '<div class="alert alert-' . e($_SESSION['pesan'][0]) . '">' . e($_SESSION['pesan'][1]) . '</div>';
    unset($_SESSION['pesan']);
}
