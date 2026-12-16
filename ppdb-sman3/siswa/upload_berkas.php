<?php
require_once '../config/database.php';
wajib_login('siswa');

$judul = 'Upload Berkas';
$set = ambil_pengaturan($pdo);

$stmt = $pdo->prepare("
    SELECT p.*
    FROM pendaftaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa
    WHERE s.id_user = ? AND p.tahun_ajaran = ?
");
$stmt->execute([$_SESSION['id_user'], $set['tahun_ajaran']]);
$daftar = $stmt->fetch();

if (!$daftar) {
    pesan('warning', 'Kirim pendaftaran dulu sebelum upload berkas.');
    header('Location: pendaftaran.php');
    exit;
}

$jenis_boleh = ['KK', 'Akta Kelahiran', 'Rapor', 'Pas Foto'];
$bisa_upload = ($daftar['status'] === 'Menunggu');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $bisa_upload) {
    $jenis = $_POST['jenis_berkas'] ?? '';
    $file = $_FILES['berkas'] ?? null;
    $error = '';
    $ext = '';

    if (!in_array($jenis, $jenis_boleh, true)) {
        $error = 'Jenis berkas tidak valid.';
    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Pilih file terlebih dahulu.';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran file maksimal 2 MB.';
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($file['tmp_name']);

        if ($jenis === 'Pas Foto') {
            $ekstensiFoto = ['jpg', 'jpeg', 'png'];
            $mimeFoto = ['image/jpeg', 'image/png'];
            $infoGambar = @getimagesize($file['tmp_name']);

            if (
                !in_array($ext, $ekstensiFoto, true) ||
                !in_array($mime, $mimeFoto, true) ||
                !$infoGambar ||
                !in_array($infoGambar['mime'], $mimeFoto, true)
            ) {
                $error = 'Pas foto harus berupa gambar JPG atau PNG yang valid.';
            }
        } else {
            $ekstensiBerkas = ['jpg', 'jpeg', 'png', 'pdf'];
            $mimeBerkas = ['image/jpeg', 'image/png', 'application/pdf'];

            if (
                !in_array($ext, $ekstensiBerkas, true) ||
                !in_array($mime, $mimeBerkas, true)
            ) {
                $error = 'Format berkas harus JPG, JPEG, PNG, atau PDF.';
            }
        }
    }

    if ($error !== '') {
        pesan('danger', $error);
    } else {
        // Nama acak mencegah penggunaan nama file kiriman pengguna.
        $namaBaru = bin2hex(random_bytes(16)) . '.' . $ext;
        $lokasiFile = '../uploads/' . $namaBaru;

        if (!move_uploaded_file($file['tmp_name'], $lokasiFile)) {
            pesan('danger', 'Berkas gagal disimpan. Silakan coba lagi.');
            header('Location: upload_berkas.php');
            exit;
        }

        // Hapus berkas lama dengan jenis yang sama jika ada.
        $lama = $pdo->prepare("
            SELECT id_berkas, nama_file
            FROM berkas
            WHERE id_pendaftaran = ? AND jenis_berkas = ?
        ");
        $lama->execute([$daftar['id_pendaftaran'], $jenis]);

        foreach ($lama->fetchAll() as $berkasLama) {
            @unlink('../uploads/' . $berkasLama['nama_file']);

            $pdo->prepare("DELETE FROM berkas WHERE id_berkas = ?")
                ->execute([$berkasLama['id_berkas']]);
        }

        $simpan = $pdo->prepare("
            INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file)
            VALUES (?, ?, ?)
        ");
        $simpan->execute([
            $daftar['id_pendaftaran'],
            $jenis,
            $namaBaru
        ]);

        pesan('success', "Berkas $jenis berhasil diunggah.");
    }

    header('Location: upload_berkas.php');
    exit;
}

$list = $pdo->prepare("
    SELECT *
    FROM berkas
    WHERE id_pendaftaran = ?
    ORDER BY tanggal_upload DESC
");
$list->execute([$daftar['id_pendaftaran']]);
$berkas = $list->fetchAll();

include '../includes/header.php';
?>

<h3>Upload Berkas</h3>

<?php if ($bisa_upload): ?>
<form method="post"
      enctype="multipart/form-data"
      class="card card-body mb-4"
      style="max-width: 560px">

  <label for="jenis_berkas" class="form-label">Jenis Berkas</label>
  <select name="jenis_berkas"
          id="jenis_berkas"
          class="form-select mb-3"
          required>
    <?php foreach ($jenis_boleh as $jenisPilihan): ?>
      <option value="<?= e($jenisPilihan) ?>">
        <?= e($jenisPilihan) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <label for="berkas" class="form-label">File</label>
  <input type="file"
         name="berkas"
         id="berkas"
         class="form-control mb-2"
         accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
         required>

  <small id="petunjuk-berkas" class="text-muted mb-3">
    JPG, JPEG, PNG, atau PDF; maksimal 2 MB.
  </small>

  <button type="submit" class="btn btn-primary">Upload</button>
</form>

<script>
const pilihanJenis = document.getElementById('jenis_berkas');
const inputBerkas = document.getElementById('berkas');
const petunjukBerkas = document.getElementById('petunjuk-berkas');

function perbaruiPetunjukBerkas() {
  const pasFoto = pilihanJenis.value === 'Pas Foto';

  if (pasFoto) {
    inputBerkas.accept = '.jpg,.jpeg,.png,image/jpeg,image/png';
    petunjukBerkas.textContent =
      'Pas foto ukuran 3 × 4, format JPG atau PNG, maksimal 2 MB.';
  } else {
    inputBerkas.accept =
      '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf';
    petunjukBerkas.textContent =
      'JPG, JPEG, PNG, atau PDF; maksimal 2 MB.';
  }
}

pilihanJenis.addEventListener('change', perbaruiPetunjukBerkas);
perbaruiPetunjukBerkas();
</script>
<?php else: ?>
<div class="alert alert-info">
  Pendaftaran sudah diproses, berkas tidak bisa diubah.
</div>
<?php endif; ?>

<div class="table-responsive">
  <table class="table bg-white">
    <thead>
      <tr>
        <th>Jenis</th>
        <th>Tanggal Upload</th>
        <th>Lihat</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($berkas as $item): ?>
        <tr>
          <td><?= e($item['jenis_berkas']) ?></td>
          <td><?= e($item['tanggal_upload']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>lihat_berkas.php?id=<?= (int) $item['id_berkas'] ?>"
               target="_blank"
               rel="noopener">
              <?= $item['jenis_berkas'] === 'Pas Foto' ? 'Lihat pas foto' : 'Buka' ?>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (!$berkas): ?>
        <tr>
          <td colspan="3" class="text-center text-muted">
            Belum ada berkas.
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include '../includes/footer.php'; ?>