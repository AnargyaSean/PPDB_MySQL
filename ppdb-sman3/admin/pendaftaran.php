<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Data Pendaftaran';
$set = ambil_pengaturan($pdo);
$ta = $set['tahun_ajaran'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    //  CREATE: admin mendaftarkan siswa 
    if ($aksi == 'tambah') {
        $id_siswa   = (int) $_POST['id_siswa'];
        $id_jurusan = (int) $_POST['id_jurusan'];

        $cek = $pdo->prepare("SELECT id_pendaftaran FROM pendaftaran WHERE id_siswa = ? AND tahun_ajaran = ?");
        $cek->execute([$id_siswa, $ta]);
        $j = $pdo->prepare("SELECT id_jurusan FROM jurusan WHERE id_jurusan = ? AND aktif = 1");
        $j->execute([$id_jurusan]);

        if ($cek->fetch()) {
            pesan('danger', 'Siswa ini sudah punya pendaftaran di tahun ajaran ini.');
        } elseif (!$j->fetch() || $id_siswa == 0) {
            pesan('danger', 'Pilih siswa dan jurusan yang valid.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO pendaftaran (id_siswa, id_jurusan, tahun_ajaran) VALUES (?,?,?)")
                ->execute([$id_siswa, $id_jurusan, $ta]);
            $id = $pdo->lastInsertId();
            $no = 'PPDB' . substr($ta, 0, 4) . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE pendaftaran SET no_pendaftaran = ? WHERE id_pendaftaran = ?")->execute([$no, $id]);
            $pdo->prepare("INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin) VALUES (?, NULL, 'Menunggu', 'Didaftarkan oleh admin', ?)")
                ->execute([$id, $_SESSION['id_user']]);
            $pdo->commit();
            pesan('success', "Pendaftaran dibuat dengan nomor $no.");
        }
    }

    //  UPDATE: ubah jurusan pilihan 
    if ($aksi == 'ubah') {
        $id = (int) $_POST['id'];
        $id_jurusan = (int) $_POST['id_jurusan'];
        $q = $pdo->prepare("SELECT status FROM pendaftaran WHERE id_pendaftaran = ?");
        $q->execute([$id]);
        $status = $q->fetchColumn();
        $j = $pdo->prepare("SELECT id_jurusan FROM jurusan WHERE id_jurusan = ? AND aktif = 1");
        $j->execute([$id_jurusan]);

        if ($status == 'Diterima') {
            pesan('danger', 'Pendaftar yang sudah diterima tidak bisa diubah jurusannya.');
        } elseif (!$j->fetch()) {
            pesan('danger', 'Jurusan tidak valid.');
        } else {
            $pdo->prepare("UPDATE pendaftaran SET id_jurusan = ? WHERE id_pendaftaran = ?")->execute([$id_jurusan, $id]);
            pesan('success', 'Jurusan pendaftaran diubah.');
        }
    }

    //  DELETE: hapus pendaftaran beserta berkasnya 
    if ($aksi == 'hapus') {
        $id = (int) $_POST['id'];
        $f = $pdo->prepare("SELECT nama_file FROM berkas WHERE id_pendaftaran = ?");
        $f->execute([$id]);
        foreach ($f->fetchAll() as $b) @unlink('../uploads/' . $b['nama_file']);
        $pdo->prepare("DELETE FROM pendaftaran WHERE id_pendaftaran = ?")->execute([$id]);
        pesan('success', 'Pendaftaran dihapus.');
    }
    header("Location: pendaftaran.php");
    exit;
}

//  READ: daftar + pencarian 
$cari = trim($_GET['cari'] ?? '');
$q = $pdo->prepare("SELECT p.*, s.nama_lengkap, s.nisn, j.kode_jurusan FROM pendaftaran p
    JOIN siswa s ON p.id_siswa = s.id_siswa JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE p.tahun_ajaran = ? AND (s.nama_lengkap LIKE ? OR p.no_pendaftaran LIKE ? OR s.nisn LIKE ?)
    ORDER BY p.id_pendaftaran DESC");
$q->execute([$ta, "%$cari%", "%$cari%", "%$cari%"]);
$daftar = $q->fetchAll();

$jurusan = $pdo->query("SELECT * FROM jurusan WHERE aktif = 1")->fetchAll();

// siswa yang belum punya pendaftaran di tahun ajaran ini
$belum = $pdo->prepare("SELECT id_siswa, nisn, nama_lengkap FROM siswa WHERE id_siswa NOT IN (SELECT id_siswa FROM pendaftaran WHERE tahun_ajaran = ?)");
$belum->execute([$ta]);
$belum = $belum->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $e = $pdo->prepare("SELECT p.*, s.nama_lengkap FROM pendaftaran p JOIN siswa s ON p.id_siswa = s.id_siswa WHERE p.id_pendaftaran = ?");
    $e->execute([(int) $_GET['edit']]);
    $edit = $e->fetch();
}
include '../includes/header.php';
?>
<h3>Data Pendaftaran - TA <?= e($ta) ?></h3>

<?php if ($edit): ?>
<form method="post" class="card card-body mb-4">
  <h5>Ubah Jurusan: <?= e($edit['no_pendaftaran']) ?> (<?= e($edit['nama_lengkap']) ?>)</h5>
  <input type="hidden" name="aksi" value="ubah">
  <input type="hidden" name="id" value="<?= $edit['id_pendaftaran'] ?>">
  <div class="row">
    <div class="col-md-6 mb-2"><select name="id_jurusan" class="form-select">
      <?php foreach ($jurusan as $j): ?>
        <option value="<?= $j['id_jurusan'] ?>" <?= $edit['id_jurusan'] == $j['id_jurusan'] ? 'selected' : '' ?>><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="col-md-6 mb-2"><button class="btn btn-primary">Simpan</button> <a href="pendaftaran.php" class="btn btn-secondary">Batal</a></div>
  </div>
</form>
<?php else: ?>
<form method="post" class="card card-body mb-4">
  <h5>Tambah Pendaftaran</h5>
  <input type="hidden" name="aksi" value="tambah">
  <div class="row">
    <div class="col-md-5 mb-2"><select name="id_siswa" class="form-select" required>
      <option value="">-- pilih siswa --</option>
      <?php foreach ($belum as $s): ?><option value="<?= $s['id_siswa'] ?>"><?= e($s['nisn']) ?> - <?= e($s['nama_lengkap']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-4 mb-2"><select name="id_jurusan" class="form-select" required>
      <option value="">-- pilih jurusan --</option>
      <?php foreach ($jurusan as $j): ?><option value="<?= $j['id_jurusan'] ?>"><?= e($j['kode_jurusan']) ?> - <?= e($j['nama_jurusan']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-3 mb-2"><button class="btn btn-primary">Tambah</button></div>
  </div>
  <small class="text-muted">Hanya siswa yang sudah punya biodata dan belum mendaftar yang muncul di daftar.</small>
</form>
<?php endif; ?>

<form class="row g-2 mb-3">
  <div class="col-auto"><input name="cari" class="form-control" placeholder="Cari nama / NISN / no. pendaftaran" value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary">Cari</button></div>
</form>
<div class="table-responsive">
<table class="table bg-white">
  <tr><th>No. Pendaftaran</th><th>Nama</th><th>NISN</th><th>Jurusan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $d): ?>
    <tr>
      <td><?= e($d['no_pendaftaran']) ?></td><td><?= e($d['nama_lengkap']) ?></td><td><?= e($d['nisn']) ?></td>
      <td><?= e($d['kode_jurusan']) ?></td><td><?= e($d['tanggal_daftar']) ?></td><td><?= badge($d['status']) ?></td>
      <td>
        <a href="verifikasi.php?id=<?= $d['id_pendaftaran'] ?>" class="btn btn-sm btn-info">Detail</a>
        <a href="?edit=<?= $d['id_pendaftaran'] ?>" class="btn btn-sm btn-warning">Ubah</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Hapus pendaftaran ini beserta berkasnya?')">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= $d['id_pendaftaran'] ?>">
          <button class="btn btn-sm btn-danger">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="7" class="text-center text-muted">Belum ada pendaftaran.</td></tr><?php endif; ?>
</table>
</div>
<?php include '../includes/footer.php'; ?>