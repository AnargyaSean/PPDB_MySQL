<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Data Jurusan';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // aktifkan / nonaktifkan
        // hapus jurusan (hanya boleh kalau belum dipakai pendaftar)
    if (isset($_POST['hapus'])) {
        try {
            $pdo->prepare("DELETE FROM jurusan WHERE id_jurusan = ?")->execute([(int) $_POST['hapus']]);
            pesan('success', 'Jurusan dihapus.');
        } catch (PDOException $ex) {
            pesan('danger', 'Jurusan sudah dipakai pendaftar, tidak bisa dihapus. Nonaktifkan saja.');
        }
    } elseif (isset($_POST['toggle'])) {
        $pdo->prepare("UPDATE jurusan SET aktif = 1 - aktif WHERE id_jurusan = ?")->execute([(int) $_POST['toggle']]);
        pesan('success', 'Status jurusan diubah.');
    } else {
        // tambah atau ubah
        $id    = (int) ($_POST['id_jurusan'] ?? 0);
        $kode  = strtoupper(trim($_POST['kode_jurusan']));
        $nama  = trim($_POST['nama_jurusan']);
        $kuota = (int) $_POST['kuota'];
        $desk  = trim($_POST['deskripsi']);

        if ($kode == '' || $nama == '' || $kuota < 0) {
            pesan('danger', 'Kode, nama, dan kuota wajib diisi dengan benar.');
        } else {
            try {
                if ($id) {
                    $pdo->prepare("UPDATE jurusan SET kode_jurusan=?, nama_jurusan=?, kuota=?, deskripsi=? WHERE id_jurusan=?")
                        ->execute([$kode, $nama, $kuota, $desk, $id]);
                } else {
                    $pdo->prepare("INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi) VALUES (?,?,?,?)")
                        ->execute([$kode, $nama, $kuota, $desk]);
                }
                pesan('success', 'Data jurusan disimpan.');
            } catch (PDOException $ex) {
                pesan('danger', 'Kode jurusan sudah dipakai.');
            }
        }
    }
    header("Location: jurusan.php");
    exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT * FROM jurusan WHERE id_jurusan = ?");
    $q->execute([(int) $_GET['edit']]);
    $edit = $q->fetch();
}
$daftar = $pdo->query("SELECT * FROM jurusan")->fetchAll();
include '../includes/header.php';
?>
<h3>Data Jurusan</h3>
<form method="post" class="card card-body mb-4">
  <h5><?= $edit ? 'Ubah Jurusan' : 'Tambah Jurusan' ?></h5>
  <input type="hidden" name="id_jurusan" value="<?= $edit['id_jurusan'] ?? 0 ?>">
  <div class="row">
    <div class="col-md-2 mb-2"><input name="kode_jurusan" class="form-control" placeholder="Kode" value="<?= e($edit['kode_jurusan'] ?? '') ?>" required></div>
    <div class="col-md-5 mb-2"><input name="nama_jurusan" class="form-control" placeholder="Nama jurusan" value="<?= e($edit['nama_jurusan'] ?? '') ?>" required></div>
    <div class="col-md-2 mb-2"><input type="number" min="0" name="kuota" class="form-control" placeholder="Kuota" value="<?= e($edit['kuota'] ?? '') ?>" required></div>
    <div class="col-12 mb-2"><input name="deskripsi" class="form-control" placeholder="Deskripsi" value="<?= e($edit['deskripsi'] ?? '') ?>"></div>
  </div>
  <div><button class="btn btn-primary">Simpan</button>
  <?php if ($edit): ?><a href="jurusan.php" class="btn btn-secondary">Batal</a><?php endif; ?></div>
</form>

<table class="table bg-white">
  <tr><th>Kode</th><th>Nama</th><th>Kuota</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $j): ?>
    <tr>
      <td><?= e($j['kode_jurusan']) ?></td><td><?= e($j['nama_jurusan']) ?></td><td><?= $j['kuota'] ?></td>
      <td><?= $j['aktif'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
      <td>
        <a href="?edit=<?= $j['id_jurusan'] ?>" class="btn btn-sm btn-warning">Ubah</a>
        <form method="post" class="d-inline">
          <button name="toggle" value="<?= $j['id_jurusan'] ?>" class="btn btn-sm btn-outline-secondary"><?= $j['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
        </form>
        <form method="post" class="d-inline" onsubmit="return confirm('Hapus jurusan ini?')">
          <button name="hapus" value="<?= $j['id_jurusan'] ?>" class="btn btn-sm btn-danger">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php include '../includes/footer.php'; ?>
