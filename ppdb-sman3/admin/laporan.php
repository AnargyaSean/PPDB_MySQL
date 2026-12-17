<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Laporan';
$set = ambil_pengaturan($pdo);
$ta = $set['tahun_ajaran'];

$cari = trim($_GET['cari'] ?? '');
$fj   = $_GET['jurusan'] ?? '';
$fs   = $_GET['status'] ?? '';

// query daftar pendaftar + filter
$sql = "SELECT p.no_pendaftaran, s.nama_lengkap, s.nisn, s.jenis_kelamin, s.asal_sekolah, j.nama_jurusan, p.status, p.tanggal_daftar
    FROM pendaftaran p JOIN siswa s ON p.id_siswa = s.id_siswa JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE p.tahun_ajaran = ?";
$param = [$ta];
if ($cari != '') {
    $sql .= " AND (s.nama_lengkap LIKE ? OR p.no_pendaftaran LIKE ?)";
    $param[] = "%$cari%";
    $param[] = "%$cari%";
}
if ($fj != '') { $sql .= " AND j.id_jurusan = ?"; $param[] = $fj; }
if ($fs != '') { $sql .= " AND p.status = ?"; $param[] = $fs; }
$sql .= " ORDER BY p.id_pendaftaran";
$q = $pdo->prepare($sql);
$q->execute($param);
$data = $q->fetchAll();

// ekspor CSV (bisa dibuka di Excel)
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_ppdb_' . str_replace('/', '-', $ta) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No Pendaftaran', 'Nama', 'NISN', 'JK', 'Asal Sekolah', 'Jurusan', 'Status', 'Tanggal Daftar']);
    foreach ($data as $row) fputcsv($out, $row);
    fclose($out);
    exit;
}

// rekap
$rekap = function ($kolom, $join = '') use ($pdo, $ta) {
    $r = $pdo->prepare("SELECT $kolom AS nama, COUNT(*) AS jml FROM pendaftaran p JOIN siswa s ON p.id_siswa = s.id_siswa JOIN jurusan j ON p.id_jurusan = j.id_jurusan WHERE p.tahun_ajaran = ? GROUP BY $kolom");
    $r->execute([$ta]);
    return $r->fetchAll();
};
$jurusan_list = $pdo->query("SELECT * FROM jurusan")->fetchAll();
include '../includes/header.php';
?>
<h3>Laporan PPDB - TA <?= e($ta) ?></h3>
<div class="row mb-3">
  <div class="col-md-4"><div class="card card-body"><h6>Per Jurusan</h6>
    <?php foreach ($rekap('j.kode_jurusan') as $r): ?><div><?= e($r['nama']) ?>: <b><?= $r['jml'] ?></b></div><?php endforeach; ?></div></div>
  <div class="col-md-4"><div class="card card-body"><h6>Per Jenis Kelamin</h6>
    <?php foreach ($rekap('s.jenis_kelamin') as $r): ?><div><?= $r['nama'] == 'L' ? 'Laki-laki' : 'Perempuan' ?>: <b><?= $r['jml'] ?></b></div><?php endforeach; ?></div></div>
  <div class="col-md-4"><div class="card card-body"><h6>Per Status</h6>
    <?php foreach ($rekap('p.status') as $r): ?><div><?= e($r['nama']) ?>: <b><?= $r['jml'] ?></b></div><?php endforeach; ?></div></div>
</div>

<form class="row g-2 mb-3">
  <div class="col-md-3"><input name="cari" class="form-control" placeholder="Cari nama / no. pendaftaran" value="<?= e($cari) ?>"></div>
  <div class="col-md-3"><select name="jurusan" class="form-select">
    <option value="">Semua jurusan</option>
    <?php foreach ($jurusan_list as $j): ?><option value="<?= $j['id_jurusan'] ?>" <?= $fj == $j['id_jurusan'] ? 'selected' : '' ?>><?= e($j['kode_jurusan']) ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-3"><select name="status" class="form-select">
    <option value="">Semua status</option>
    <?php foreach (['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'] as $st): ?><option <?= $fs == $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
  </select></div>
 <div class="col-md-3 d-flex flex-wrap gap-2">
  <button type="submit" class="btn btn-primary">Filter</button>

  <button type="submit" name="export" value="csv" class="btn btn-success">
    Ekspor CSV
  </button>

  <button type="submit"
          formaction="laporan_pdf.php"
          formmethod="get"
          class="btn btn-danger">
    Ekspor PDF
  </button>
</div>
</form>

<div class="table-responsive">
<table class="table bg-white">
  <tr><th>No. Pendaftaran</th><th>Nama</th><th>NISN</th><th>JK</th><th>Asal Sekolah</th><th>Jurusan</th><th>Status</th></tr>
  <?php foreach ($data as $d): ?>
    <tr><td><?= e($d['no_pendaftaran']) ?></td><td><?= e($d['nama_lengkap']) ?></td><td><?= e($d['nisn']) ?></td><td><?= e($d['jenis_kelamin']) ?></td>
      <td><?= e($d['asal_sekolah']) ?></td><td><?= e($d['nama_jurusan']) ?></td><td><?= badge($d['status']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$data): ?><tr><td colspan="7" class="text-center text-muted">Tidak ada data.</td></tr><?php endif; ?>
</table>
</div>
<?php include '../includes/footer.php'; ?>
