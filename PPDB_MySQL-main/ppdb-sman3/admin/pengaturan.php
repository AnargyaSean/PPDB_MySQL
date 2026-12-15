<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Pengaturan';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ta     = trim($_POST['tahun_ajaran']);
    $buka   = $_POST['tanggal_buka'];
    $tutup  = $_POST['tanggal_tutup'];
    $umum   = $_POST['tanggal_pengumuman'];
    $dibuka = isset($_POST['pengumuman_dibuka']) ? 1 : 0;

    if (!preg_match('/^[0-9]{4}\/[0-9]{4}$/', $ta)) {
        pesan('danger', 'Format tahun ajaran harus seperti 2027/2028.');
    } elseif ($tutup < $buka) {
        pesan('danger', 'Tanggal tutup tidak boleh sebelum tanggal buka.');
    } else {
        $pdo->prepare("UPDATE pengaturan SET tahun_ajaran=?, tanggal_buka=?, tanggal_tutup=?, tanggal_pengumuman=?, pengumuman_dibuka=? WHERE id=1")
            ->execute([$ta, $buka, $tutup, $umum, $dibuka]);
        pesan('success', 'Pengaturan disimpan.');
    }
    header("Location: pengaturan.php");
    exit;
}
$set = ambil_pengaturan($pdo);
include '../includes/header.php';
?>
<h3>Pengaturan PPDB</h3>
<form method="post" class="card card-body" style="max-width:500px">
  <label class="form-label">Tahun Ajaran</label>
  <input name="tahun_ajaran" class="form-control mb-3" value="<?= e($set['tahun_ajaran']) ?>">
  <label class="form-label">Tanggal Buka</label>
  <input type="date" name="tanggal_buka" class="form-control mb-3" value="<?= e($set['tanggal_buka']) ?>">
  <label class="form-label">Tanggal Tutup</label>
  <input type="date" name="tanggal_tutup" class="form-control mb-3" value="<?= e($set['tanggal_tutup']) ?>">
  <label class="form-label">Tanggal Pengumuman</label>
  <input type="date" name="tanggal_pengumuman" class="form-control mb-3" value="<?= e($set['tanggal_pengumuman']) ?>">
  <div class="form-check mb-3">
    <input type="checkbox" class="form-check-input" name="pengumuman_dibuka" id="umum" <?= $set['pengumuman_dibuka'] ? 'checked' : '' ?>>
    <label class="form-check-label" for="umum">Buka pengumuman hasil seleksi untuk siswa</label>
  </div>
  <button class="btn btn-primary">Simpan</button>
</form>
<?php include '../includes/footer.php'; ?>
