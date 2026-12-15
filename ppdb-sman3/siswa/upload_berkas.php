<?php
require_once '../config/database.php';
wajib_login('siswa');
$judul = 'Upload Berkas';
$set = ambil_pengaturan($pdo);

$stmt = $pdo->prepare("SELECT p.* FROM pendaftaran p JOIN siswa s ON p.id_siswa = s.id_siswa WHERE s.id_user = ? AND p.tahun_ajaran = ?");
$stmt->execute([$_SESSION['id_user'], $set['tahun_ajaran']]);
$daftar = $stmt->fetch();
if (!$daftar) {
    pesan('warning', 'Kirim pendaftaran dulu sebelum upload berkas.');
    header("Location: pendaftaran.php");
    exit;
}

$jenis_boleh = ['KK', 'Akta Kelahiran', 'Rapor', 'Pas Foto'];
$ekstensi_boleh = ['jpg', 'jpeg', 'png', 'pdf'];
$bisa_upload = ($daftar['status'] == 'Menunggu');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $bisa_upload) {
    $jenis = $_POST['jenis_berkas'] ?? '';
    $file  = $_FILES['berkas'] ?? null;
    $error = '';

    if (!in_array($jenis, $jenis_boleh)) {
        $error = 'Jenis berkas tidak valid.';
    } elseif (!$file || $file['error'] != 0) {
        $error = 'Pilih file terlebih dahulu.';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 2 MB.';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($file['tmp_name']);
        $mime_boleh = ['image/jpeg', 'image/png', 'application/pdf'];
        if (!in_array($ext, $ekstensi_boleh) || !in_array($mime, $mime_boleh)) {
            $error = 'Format file harus JPG, JPEG, PNG, atau PDF.';
        }
    }

    if ($error) {
        pesan('danger', $error);
    } else {
        // nama file diacak supaya aman
        $nama_baru = bin2hex(random_bytes(8)) . '.' . $ext;
        move_uploaded_file($file['tmp_name'], '../uploads/' . $nama_baru);

        // kalau jenis ini sudah pernah diupload, file lama dihapus
        $lama = $pdo->prepare("SELECT id_berkas, nama_file FROM berkas WHERE id_pendaftaran = ? AND jenis_berkas = ?");
        $lama->execute([$daftar['id_pendaftaran'], $jenis]);
        foreach ($lama->fetchAll() as $b) {
            @unlink('../uploads/' . $b['nama_file']);
            $pdo->prepare("DELETE FROM berkas WHERE id_berkas = ?")->execute([$b['id_berkas']]);
        }
        $pdo->prepare("INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file) VALUES (?,?,?)")
            ->execute([$daftar['id_pendaftaran'], $jenis, $nama_baru]);
        pesan('success', "Berkas $jenis berhasil diunggah.");
    }
    header("Location: upload_berkas.php");
    exit;
}

$list = $pdo->prepare("SELECT * FROM berkas WHERE id_pendaftaran = ?");
$list->execute([$daftar['id_pendaftaran']]);
$berkas = $list->fetchAll();
include '../includes/header.php';
?>
<h3>Upload Berkas</h3>
<?php if ($bisa_upload): ?>
<form method="post" enctype="multipart/form-data" class="card card-body mb-4" style="max-width:500px">
  <label class="form-label">Jenis Berkas</label>
  <select name="jenis_berkas" class="form-select mb-3">
    <?php foreach ($jenis_boleh as $j): ?><option><?= e($j) ?></option><?php endforeach; ?>
  </select>
  <label class="form-label">File (JPG, JPEG, PNG, PDF, maks 2 MB)</label>
  <input type="file" name="berkas" class="form-control mb-3" required>
  <button class="btn btn-primary">Upload</button>
</form>
<?php else: ?>
  <div class="alert alert-info">Pendaftaran sudah diproses, berkas tidak bisa diubah.</div>
<?php endif; ?>

<table class="table bg-white">
  <tr><th>Jenis</th><th>Tanggal Upload</th><th>Lihat</th></tr>
  <?php foreach ($berkas as $b): ?>
    <tr>
      <td><?= e($b['jenis_berkas']) ?></td>
      <td><?= e($b['tanggal_upload']) ?></td>
      <td><a href="<?= BASE_URL ?>lihat_berkas.php?id=<?= $b['id_berkas'] ?>" target="_blank">Buka</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$berkas): ?><tr><td colspan="3" class="text-center text-muted">Belum ada berkas.</td></tr><?php endif; ?>
</table>
<?php include '../includes/footer.php'; ?>
