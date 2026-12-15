<?php
require_once '../config/database.php';
wajib_login('siswa');
$judul = 'Pendaftaran';
$set = ambil_pengaturan($pdo);

// biodata harus lengkap dulu
$stmt = $pdo->prepare("SELECT * FROM siswa WHERE id_user = ?");
$stmt->execute([$_SESSION['id_user']]);
$siswa = $stmt->fetch();
if (!$siswa) {
    pesan('warning', 'Lengkapi biodata dulu sebelum mendaftar.');
    header("Location: biodata.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM pendaftaran WHERE id_siswa = ? AND tahun_ajaran = ?");
$stmt->execute([$siswa['id_siswa'], $set['tahun_ajaran']]);
$daftar = $stmt->fetch();

$hari_ini = date('Y-m-d');
$periode_buka = ($hari_ini >= $set['tanggal_buka'] && $hari_ini <= $set['tanggal_tutup']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_jurusan = (int) ($_POST['id_jurusan'] ?? 0);
    $cek = $pdo->prepare("SELECT id_jurusan FROM jurusan WHERE id_jurusan = ? AND aktif = 1");
    $cek->execute([$id_jurusan]);

    if (!$cek->fetch()) {
        pesan('danger', 'Jurusan tidak valid.');
    } elseif (!$daftar) {
        if (!$periode_buka) {
            pesan('danger', 'Pendaftaran sedang ditutup.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO pendaftaran (id_siswa, id_jurusan, tahun_ajaran) VALUES (?,?,?)")
                ->execute([$siswa['id_siswa'], $id_jurusan, $set['tahun_ajaran']]);
            $id = $pdo->lastInsertId();
            // nomor pendaftaran contoh: PPDB2027-0001
            $no = 'PPDB' . substr($set['tahun_ajaran'], 0, 4) . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE pendaftaran SET no_pendaftaran = ? WHERE id_pendaftaran = ?")->execute([$no, $id]);
            $pdo->prepare("INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan) VALUES (?, NULL, 'Menunggu', 'Pendaftaran dikirim')")
                ->execute([$id]);
            $pdo->commit();
            pesan('success', "Pendaftaran berhasil. Nomor pendaftaran kamu: $no");
        }
    } elseif ($daftar['status'] == 'Menunggu') {
        $pdo->prepare("UPDATE pendaftaran SET id_jurusan = ? WHERE id_pendaftaran = ?")
            ->execute([$id_jurusan, $daftar['id_pendaftaran']]);
        pesan('success', 'Pilihan jurusan diperbarui.');
    } else {
        pesan('danger', 'Pendaftaran sudah diproses, tidak bisa diubah.');
    }
    header("Location: pendaftaran.php");
    exit;
}

$jurusan = $pdo->query("SELECT * FROM jurusan WHERE aktif = 1")->fetchAll();
include '../includes/header.php';
?>
<h3>Pendaftaran Tahun Ajaran <?= e($set['tahun_ajaran']) ?></h3>
<?php if ($daftar): ?>
  <div class="alert alert-success">
    Nomor pendaftaran: <b><?= e($daftar['no_pendaftaran']) ?></b> | Status: <?= badge(status_tampil($daftar['status'], $set)) ?>
  </div>
<?php elseif (!$periode_buka): ?>
  <div class="alert alert-warning">Pendaftaran sedang ditutup.</div>
<?php endif; ?>

<?php if ($daftar || $periode_buka): ?>
<form method="post" class="card card-body" style="max-width:500px">
  <label class="form-label">Pilih Jurusan</label>
  <select name="id_jurusan" class="form-select mb-3" <?= ($daftar && $daftar['status'] != 'Menunggu') ? 'disabled' : '' ?> required>
    <option value="">-- pilih jurusan --</option>
    <?php foreach ($jurusan as $j): ?>
      <option value="<?= $j['id_jurusan'] ?>" <?= ($daftar && $daftar['id_jurusan'] == $j['id_jurusan']) ? 'selected' : '' ?>>
        <?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <?php if (!$daftar || $daftar['status'] == 'Menunggu'): ?>
    <button class="btn btn-primary"><?= $daftar ? 'Ubah Jurusan' : 'Kirim Pendaftaran' ?></button>
  <?php endif; ?>
</form>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
