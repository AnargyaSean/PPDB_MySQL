<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Data Siswa';

// hapus siswa (akun, biodata, pendaftaran ikut terhapus lewat foreign key)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus'])) {
    $id = (int) $_POST['hapus'];
    $f = $pdo->prepare("SELECT b.nama_file FROM berkas b JOIN pendaftaran p ON b.id_pendaftaran = p.id_pendaftaran WHERE p.id_siswa = ?");
    $f->execute([$id]);
    foreach ($f->fetchAll() as $b) @unlink('../uploads/' . $b['nama_file']);
    $pdo->prepare("DELETE FROM users WHERE id_user = (SELECT id_user FROM siswa WHERE id_siswa = ?)")->execute([$id]);
    pesan('success', 'Data siswa dihapus.');
    header("Location: siswa.php");
    exit;
}

// simpan hasil edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan'])) {
    $pdo->prepare("UPDATE siswa SET nama_lengkap=?, asal_sekolah=?, no_hp=?, alamat=? WHERE id_siswa=?")
        ->execute([trim($_POST['nama_lengkap']), trim($_POST['asal_sekolah']), trim($_POST['no_hp']), trim($_POST['alamat']), (int) $_POST['simpan']]);
    pesan('success', 'Data siswa diperbarui.');
    header("Location: siswa.php");
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM siswa WHERE id_siswa = ?");
    $q->execute([(int) $_GET['edit']]);
    $edit = $q->fetch();
}

$cari = trim($_GET['cari'] ?? '');
$q = $pdo->prepare("SELECT s.*, u.email FROM siswa s JOIN users u ON s.id_user = u.id_user
    WHERE s.nama_lengkap LIKE ? OR s.nisn LIKE ? ORDER BY s.id_siswa DESC");
$q->execute(["%$cari%", "%$cari%"]);
$daftar = $q->fetchAll();
include '../includes/header.php';
?>
<h3>Data Calon Siswa</h3>
<?php if ($edit): ?>
<form method="post" class="card card-body mb-4">
  <h5>Ubah Data: <?= e($edit['nisn']) ?></h5>
  <div class="row">
    <div class="col-md-6 mb-2"><input name="nama_lengkap" class="form-control" value="<?= e($edit['nama_lengkap']) ?>" required></div>
    <div class="col-md-6 mb-2"><input name="asal_sekolah" class="form-control" value="<?= e($edit['asal_sekolah']) ?>" required></div>
    <div class="col-md-6 mb-2"><input name="no_hp" class="form-control" value="<?= e($edit['no_hp']) ?>" required></div>
    <div class="col-md-6 mb-2"><input name="alamat" class="form-control" value="<?= e($edit['alamat']) ?>" required></div>
  </div>
  <div><button name="simpan" value="<?= $edit['id_siswa'] ?>" class="btn btn-primary">Simpan</button>
  <a href="siswa.php" class="btn btn-secondary">Batal</a></div>
</form>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto"><input name="cari" class="form-control" placeholder="Cari nama / NISN" value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Cari</button></div>
</form>
<div class="table-responsive">
<table class="table bg-white">
  <tr><th>NISN</th><th>Nama</th><th>JK</th><th>Asal Sekolah</th><th>No. HP</th><th>Email</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $s): ?>
    <tr>
      <td><?= e($s['nisn']) ?></td><td><?= e($s['nama_lengkap']) ?></td><td><?= e($s['jenis_kelamin']) ?></td>
      <td><?= e($s['asal_sekolah']) ?></td><td><?= e($s['no_hp']) ?></td><td><?= e($s['email']) ?></td>
      <td>
        <a href="?edit=<?= $s['id_siswa'] ?>" class="btn btn-sm btn-warning">Ubah</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Hapus siswa ini beserta pendaftarannya?')">
          <button name="hapus" value="<?= $s['id_siswa'] ?>" class="btn btn-sm btn-danger">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="7" class="text-center text-muted">Tidak ada data.</td></tr><?php endif; ?>
</table>
</div>
<?php include '../includes/footer.php'; ?>
