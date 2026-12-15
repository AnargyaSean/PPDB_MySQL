<?php
require_once '../config/database.php';
wajib_login('admin');
$judul = 'Seleksi';
$set = ambil_pengaturan($pdo);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id   = (int) $_POST['id'];
    $aksi = $_POST['aksi'] ?? '';

    $q = $pdo->prepare("SELECT id_jurusan, status FROM pendaftaran WHERE id_pendaftaran = ?");
    $q->execute([$id]);
    $p = $q->fetch();

    if ($p && $aksi == 'terima') {
        // cek kuota: jumlah diterima tidak boleh melebihi kuota
        $k = $pdo->prepare("SELECT kuota, (SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima') AS terisi FROM jurusan WHERE id_jurusan = ?");
        $k->execute([$p['id_jurusan'], $set['tahun_ajaran'], $p['id_jurusan']]);
        $kuota = $k->fetch();
        if ($kuota['terisi'] >= $kuota['kuota']) {
            pesan('danger', 'Kuota jurusan sudah penuh.');
        } else {
            $pdo->beginTransaction();
            ubah_status($pdo, $id, 'Diterima', 'Lolos seleksi', $_SESSION['id_user']);
            $pdo->commit();
            pesan('success', 'Siswa diterima.');
        }
    } elseif ($p && $aksi == 'tolak') {
        $pdo->beginTransaction();
        ubah_status($pdo, $id, 'Ditolak', 'Tidak lolos seleksi', $_SESSION['id_user']);
        $pdo->commit();
        pesan('success', 'Siswa ditolak.');
    } elseif ($p && $aksi == 'batal') {
        $pdo->beginTransaction();
        ubah_status($pdo, $id, 'Diverifikasi', 'Hasil seleksi dibatalkan', $_SESSION['id_user']);
        $pdo->commit();
        pesan('success', 'Hasil seleksi dibatalkan.');
    }
    header("Location: seleksi.php");
    exit;
}

$q = $pdo->prepare("SELECT p.id_pendaftaran, p.no_pendaftaran, p.status, s.nama_lengkap, s.asal_sekolah, j.kode_jurusan
    FROM pendaftaran p JOIN siswa s ON p.id_siswa = s.id_siswa JOIN jurusan j ON p.id_jurusan = j.id_jurusan
    WHERE p.tahun_ajaran = ? AND p.status IN ('Diverifikasi','Diterima','Ditolak')
    ORDER BY j.kode_jurusan, p.id_pendaftaran");
$q->execute([$set['tahun_ajaran']]);
$daftar = $q->fetchAll();
include '../includes/header.php';
?>
<h3>Seleksi Pendaftar</h3>
<p class="text-muted">Hanya pendaftar yang sudah diverifikasi yang muncul di sini. Pengumuman dibuka lewat menu Pengaturan.</p>
<table class="table bg-white">
  <tr><th>No. Pendaftaran</th><th>Nama</th><th>Asal Sekolah</th><th>Jurusan</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($daftar as $d): ?>
    <tr>
      <td><?= e($d['no_pendaftaran']) ?></td><td><?= e($d['nama_lengkap']) ?></td><td><?= e($d['asal_sekolah']) ?></td>
      <td><?= e($d['kode_jurusan']) ?></td><td><?= badge($d['status']) ?></td>
      <td>
        <form method="post" class="d-inline">
          <input type="hidden" name="id" value="<?= $d['id_pendaftaran'] ?>">
          <?php if ($d['status'] == 'Diverifikasi'): ?>
            <button name="aksi" value="terima" class="btn btn-sm btn-success">Terima</button>
            <button name="aksi" value="tolak" class="btn btn-sm btn-danger">Tolak</button>
          <?php else: ?>
            <button name="aksi" value="batal" class="btn btn-sm btn-outline-secondary">Batalkan</button>
          <?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="6" class="text-center text-muted">Belum ada pendaftar yang diverifikasi.</td></tr><?php endif; ?>
</table>
<?php include '../includes/footer.php'; ?>
