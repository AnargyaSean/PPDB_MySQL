<?php
require_once '../config/database.php';
wajib_login('siswa');
$judul = 'Biodata';
$id_user = $_SESSION['id_user'];

$stmt = $pdo->prepare("SELECT * FROM siswa WHERE id_user = ?");
$stmt->execute([$id_user]);
$siswa = $stmt->fetch();

// biodata terkunci kalau pendaftaran sudah diproses admin
$terkunci = false;
if ($siswa) {
    $c = $pdo->prepare("SELECT id_pendaftaran FROM pendaftaran WHERE id_siswa = ? AND status <> 'Menunggu'");
    $c->execute([$siswa['id_siswa']]);
    $terkunci = (bool) $c->fetch();
}

$error = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$terkunci) {
    $nisn   = trim($_POST['nisn'] ?? '');
    $nama   = trim($_POST['nama_lengkap'] ?? '');
    $jk     = $_POST['jenis_kelamin'] ?? '';
    $tempat = trim($_POST['tempat_lahir'] ?? '');
    $tgl    = $_POST['tanggal_lahir'] ?? '';
    $alamat = trim($_POST['alamat'] ?? '');
    $asal   = trim($_POST['asal_sekolah'] ?? '');
    $hp     = trim($_POST['no_hp'] ?? '');

    if (!preg_match('/^[0-9]{10}$/', $nisn)) $error[] = 'NISN harus 10 digit angka.';
    if ($nama == '' || $tempat == '' || $alamat == '' || $asal == '') $error[] = 'Semua field wajib diisi.';
    if ($jk != 'L' && $jk != 'P') $error[] = 'Pilih jenis kelamin.';
    if (!strtotime($tgl)) $error[] = 'Tanggal lahir tidak valid.';
    if (!preg_match('/^08[0-9]{8,12}$/', $hp)) $error[] = 'Nomor HP tidak valid (contoh 081234567890).';

    // NISN harus unik
    if (!$error) {
        $cek = $pdo->prepare("SELECT id_siswa FROM siswa WHERE nisn = ? AND id_user <> ?");
        $cek->execute([$nisn, $id_user]);
        if ($cek->fetch()) $error[] = 'NISN sudah dipakai siswa lain.';
    }

    if (!$error) {
        if ($siswa) {
            $sql = "UPDATE siswa SET nisn=?, nama_lengkap=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, alamat=?, asal_sekolah=?, no_hp=? WHERE id_user=?";
        } else {
            $sql = "INSERT INTO siswa (nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, asal_sekolah, no_hp, id_user) VALUES (?,?,?,?,?,?,?,?,?)";
        }
        $pdo->prepare($sql)->execute([$nisn, $nama, $jk, $tempat, $tgl, $alamat, $asal, $hp, $id_user]);
        pesan('success', 'Biodata berhasil disimpan.');
        header("Location: biodata.php");
        exit;
    }
}

// isi form: dari POST kalau ada error, kalau tidak dari database
$data = ($_SERVER['REQUEST_METHOD'] == 'POST') ? $_POST : ($siswa ?: []);
$email = $pdo->prepare("SELECT email FROM users WHERE id_user = ?");
$email->execute([$id_user]);
include '../includes/header.php';
?>
<h3>Biodata Calon Siswa</h3>
<?php if ($terkunci): ?><div class="alert alert-info">Pendaftaran sudah diproses admin, biodata tidak bisa diubah.</div><?php endif; ?>
<?php foreach ($error as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card card-body">
  <fieldset <?= $terkunci ? 'disabled' : '' ?>>
  <div class="row">
    <div class="col-md-6 mb-3"><label class="form-label">NISN</label>
      <input type="text" name="nisn" class="form-control" maxlength="10" value="<?= e($data['nisn'] ?? '') ?>"></div>
    <div class="col-md-6 mb-3"><label class="form-label">Nama Lengkap</label>
      <input type="text" name="nama_lengkap" class="form-control" value="<?= e($data['nama_lengkap'] ?? $_SESSION['nama']) ?>"></div>
    <div class="col-md-6 mb-3"><label class="form-label">Jenis Kelamin</label>
      <select name="jenis_kelamin" class="form-select">
        <option value="">-- pilih --</option>
        <option value="L" <?= ($data['jenis_kelamin'] ?? '') == 'L' ? 'selected' : '' ?>>Laki-laki</option>
        <option value="P" <?= ($data['jenis_kelamin'] ?? '') == 'P' ? 'selected' : '' ?>>Perempuan</option>
      </select></div>
    <div class="col-md-6 mb-3"><label class="form-label">Email</label>
      <input type="text" class="form-control" value="<?= e($email->fetchColumn()) ?>" disabled></div>
    <div class="col-md-6 mb-3"><label class="form-label">Tempat Lahir</label>
      <input type="text" name="tempat_lahir" class="form-control" value="<?= e($data['tempat_lahir'] ?? '') ?>"></div>
    <div class="col-md-6 mb-3"><label class="form-label">Tanggal Lahir</label>
      <input type="date" name="tanggal_lahir" class="form-control" value="<?= e($data['tanggal_lahir'] ?? '') ?>"></div>
    <div class="col-12 mb-3"><label class="form-label">Alamat</label>
      <textarea name="alamat" class="form-control" rows="2"><?= e($data['alamat'] ?? '') ?></textarea></div>
    <div class="col-md-6 mb-3"><label class="form-label">Asal Sekolah</label>
      <input type="text" name="asal_sekolah" class="form-control" value="<?= e($data['asal_sekolah'] ?? '') ?>"></div>
    <div class="col-md-6 mb-3"><label class="form-label">No. HP</label>
      <input type="text" name="no_hp" class="form-control" value="<?= e($data['no_hp'] ?? '') ?>"></div>
  </div>
  <button class="btn btn-primary">Simpan Biodata</button>
  </fieldset>
</form>
<?php include '../includes/footer.php'; ?>
