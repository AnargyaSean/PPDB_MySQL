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

// tambah siswa baru (akun + biodata sekaligus)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']); $email = trim($_POST['email']); $pass = $_POST['password'];
    $nisn = trim($_POST['nisn']); $jk = $_POST['jenis_kelamin'] ?? ''; $tempat = trim($_POST['tempat_lahir']);
    $tgl = $_POST['tanggal_lahir']; $alamat = trim($_POST['alamat']); $asal = trim($_POST['asal_sekolah']); $hp = trim($_POST['no_hp']);

    $error = '';
    if ($nama == '' || $tempat == '' || $alamat == '' || $asal == '') $error = 'Semua field wajib diisi.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Format email tidak valid.';
    elseif (strlen($pass) < 6) $error = 'Password minimal 6 karakter.';
    elseif (!preg_match('/^[0-9]{10}$/', $nisn)) $error = 'NISN harus 10 digit angka.';
    elseif ($jk != 'L' && $jk != 'P') $error = 'Pilih jenis kelamin.';
    elseif (!strtotime($tgl)) $error = 'Tanggal lahir tidak valid.';
    elseif (!preg_match('/^08[0-9]{8,12}$/', $hp)) $error = 'Nomor HP tidak valid.';
    else {
        $c = $pdo->prepare("SELECT (SELECT COUNT(*) FROM users WHERE email = ?) + (SELECT COUNT(*) FROM siswa WHERE nisn = ?)");
        $c->execute([$email, $nisn]);
        if ($c->fetchColumn() > 0) $error = 'Email atau NISN sudah terdaftar.';
    }

    if ($error) {
        pesan('danger', $error);
        header("Location: siswa.php?tambah=1");
        exit;
    }
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?,?,?, 'siswa')")
        ->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT)]);
    $id_user = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO siswa (id_user, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, asal_sekolah, no_hp) VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute([$id_user, $nisn, $nama, $jk, $tempat, $tgl, $alamat, $asal, $hp]);
    $pdo->commit();
    pesan('success', 'Siswa baru ditambahkan.');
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

<?php if (isset($_GET['tambah'])): ?>
<form method="post" class="card card-body mb-4">
  <h5>Tambah Siswa Baru</h5>
  <div class="row">
    <div class="col-md-4 mb-2"><input name="nama" class="form-control" placeholder="Nama lengkap" required></div>
    <div class="col-md-4 mb-2"><input type="email" name="email" class="form-control" placeholder="Email" required></div>
    <div class="col-md-4 mb-2"><input type="password" name="password" class="form-control" placeholder="Password (min. 6)" required></div>
    <div class="col-md-4 mb-2"><input name="nisn" class="form-control" maxlength="10" placeholder="NISN (10 digit)" required></div>
    <div class="col-md-4 mb-2"><select name="jenis_kelamin" class="form-select" required>
      <option value="">Jenis kelamin</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
    <div class="col-md-4 mb-2"><input name="no_hp" class="form-control" placeholder="No. HP (08...)" required></div>
    <div class="col-md-6 mb-2"><input name="tempat_lahir" class="form-control" placeholder="Tempat lahir" required></div>
    <div class="col-md-6 mb-2"><input type="date" name="tanggal_lahir" class="form-control" required></div>
    <div class="col-md-6 mb-2"><input name="asal_sekolah" class="form-control" placeholder="Asal sekolah" required></div>
    <div class="col-md-6 mb-2"><input name="alamat" class="form-control" placeholder="Alamat" required></div>
  </div>
  <div><button name="tambah" value="1" class="btn btn-primary">Simpan</button> <a href="siswa.php" class="btn btn-secondary">Batal</a></div>
</form>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto"><input name="cari" class="form-control" placeholder="Cari nama / NISN" value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Cari</button></div>
  <div class="col-auto"><a href="?tambah=1" class="btn btn-success">+ Tambah Siswa</a></div>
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
