<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Verifikasi';
$set = ambil_pengaturan($pdo);

// simpan hasil verifikasi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id      = (int) $_POST['id'];
    $status  = $_POST['status'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    $q = $pdo->prepare("SELECT status FROM pendaftaran WHERE id_pendaftaran = ?");
    $q->execute([$id]);
    $sekarang = $q->fetchColumn();

    if (!in_array($status, ['Menunggu', 'Diverifikasi', 'Ditolak'])) {
        pesan('danger', 'Status tidak valid.');
    } elseif ($sekarang == 'Diterima') {
        pesan('danger', 'Siswa sudah diterima, ubah lewat menu Seleksi.');
    } elseif ($status == 'Ditolak' && $catatan == '') {
        pesan('danger', 'Catatan wajib diisi kalau menolak.');
    } else {
        $pdo->beginTransaction();
        ubah_status($pdo, $id, $status, $catatan, $_SESSION['id_user']);
        $pdo->commit();
        pesan('success', 'Status pendaftaran diperbarui.');
    }
    header("Location: verifikasi.php?id=$id");
    exit;
}

$detail = null;
if (isset($_GET['id'])) {
    $q = $pdo->prepare("SELECT p.*, s.*, j.nama_jurusan, u.email FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        JOIN users u ON s.id_user = u.id_user
        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        WHERE p.id_pendaftaran = ?");
    $q->execute([(int) $_GET['id']]);
    $detail = $q->fetch();
}

if ($detail) {
    $b = $pdo->prepare("SELECT * FROM berkas WHERE id_pendaftaran = ?");
    $b->execute([$detail['id_pendaftaran']]);
    $berkas = $b->fetchAll();
    $r = $pdo->prepare("SELECT r.*, u.nama FROM riwayat_status r LEFT JOIN users u ON r.id_admin = u.id_user WHERE r.id_pendaftaran = ? ORDER BY r.id_riwayat DESC");
    $r->execute([$detail['id_pendaftaran']]);
    $riwayat = $r->fetchAll();
} else {
    $q = $pdo->prepare("SELECT p.id_pendaftaran, p.no_pendaftaran, p.status, s.nama_lengkap, j.kode_jurusan
        FROM pendaftaran p JOIN siswa s ON p.id_siswa = s.id_siswa JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        WHERE p.tahun_ajaran = ? ORDER BY FIELD(p.status, 'Menunggu', 'Diverifikasi', 'Ditolak', 'Diterima'), p.id_pendaftaran");
    $q->execute([$set['tahun_ajaran']]);
    $daftar = $q->fetchAll();
}
include '../includes/header.php';
?>
<h3>Verifikasi Pendaftaran</h3>
<?php if ($detail): ?>
  <a href="verifikasi.php" class="btn btn-sm btn-secondary mb-3">&laquo; Kembali</a>
  <div class="row">
    <div class="col-md-6 mb-3"><div class="card card-body">
      <h5><?= e($detail['no_pendaftaran']) ?> <?= badge($detail['status']) ?></h5>
      <p class="mb-1">Nama: <?= e($detail['nama_lengkap']) ?> (<?= e($detail['jenis_kelamin']) ?>)</p>
      <p class="mb-1">NISN: <?= e($detail['nisn']) ?></p>
      <p class="mb-1">TTL: <?= e($detail['tempat_lahir']) ?>, <?= e($detail['tanggal_lahir']) ?></p>
      <p class="mb-1">Alamat: <?= e($detail['alamat']) ?></p>
      <p class="mb-1">Asal sekolah: <?= e($detail['asal_sekolah']) ?></p>
      <p class="mb-1">No. HP: <?= e($detail['no_hp']) ?> | Email: <?= e($detail['email']) ?></p>
      <p class="mb-0">Jurusan: <?= e($detail['nama_jurusan']) ?></p>
    </div></div>
    <div class="col-md-6 mb-3"><div class="card card-body">
      <h5>Berkas</h5>
<ul class="mb-0">
  <?php foreach ($berkas as $b): ?>
    <li class="mb-2">
      <?= e($b['jenis_berkas']) ?> -
      <a href="<?= BASE_URL ?>lihat_berkas.php?id=<?= (int) $b['id_berkas'] ?>"
         target="_blank"
         rel="noopener">
        Buka
      </a>

      <?php if ($b['jenis_berkas'] === 'Pas Foto'): ?>
        <div class="mt-2">
          <a href="<?= BASE_URL ?>lihat_berkas.php?id=<?= (int) $b['id_berkas'] ?>"
             target="_blank"
             rel="noopener">
            <img src="<?= BASE_URL ?>lihat_berkas.php?id=<?= (int) $b['id_berkas'] ?>"
                 alt="Pas foto <?= e($detail['nama_lengkap']) ?>"
                 style="width:120px;height:160px;object-fit:cover;border:1px solid #dee2e6;border-radius:4px">
          </a>
        </div>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>

  <?php if (!$berkas): ?>
    <li class="text-muted">Belum ada berkas.</li>
  <?php endif; ?>
</ul>
    </div></div>
  </div>

  <?php if ($detail['status'] != 'Diterima'): ?>
  <form method="post" class="card card-body mb-3">
    <input type="hidden" name="id" value="<?= $detail['id_pendaftaran'] ?>">
    <div class="row">
      <div class="col-md-3 mb-2">
        <select name="status" class="form-select">
          <option>Menunggu</option><option>Diverifikasi</option><option>Ditolak</option>
        </select></div>
      <div class="col-md-7 mb-2"><input name="catatan" class="form-control" placeholder="Catatan (wajib jika ditolak)"></div>
      <div class="col-md-2 mb-2"><button class="btn btn-primary w-100">Simpan</button></div>
    </div>
  </form>
  <?php endif; ?>

  <h5>Riwayat Status</h5>
  <table class="table bg-white">
    <tr><th>Tanggal</th><th>Dari</th><th>Ke</th><th>Catatan</th><th>Oleh</th></tr>
    <?php foreach ($riwayat as $h): ?>
      <tr><td><?= e($h['tanggal_perubahan']) ?></td><td><?= e($h['status_sebelumnya']) ?></td><td><?= e($h['status_baru']) ?></td><td><?= e($h['catatan']) ?></td><td><?= e($h['nama'] ?? 'Siswa') ?></td></tr>
    <?php endforeach; ?>
  </table>
<?php else: ?>
  <table class="table bg-white">
    <tr><th>No. Pendaftaran</th><th>Nama</th><th>Jurusan</th><th>Status</th><th></th></tr>
    <?php foreach ($daftar as $d): ?>
      <tr><td><?= e($d['no_pendaftaran']) ?></td><td><?= e($d['nama_lengkap']) ?></td><td><?= e($d['kode_jurusan']) ?></td>
        <td><?= badge($d['status']) ?></td><td><a href="?id=<?= $d['id_pendaftaran'] ?>" class="btn btn-sm btn-primary">Periksa</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="5" class="text-center text-muted">Belum ada pendaftar.</td></tr><?php endif; ?>
  </table>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
