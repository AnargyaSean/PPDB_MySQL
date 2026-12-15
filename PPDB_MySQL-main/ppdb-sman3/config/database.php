<?php
// Koneksi database + fungsi-fungsi kecil yang dipakai di banyak halaman
session_start();

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_ppdb_sman3";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// sesuaikan dengan nama folder di htdocs
define('BASE_URL', '/PPDB_MySQL-main/');

// supaya tanda < > di data tidak jadi script (XSS)
function e($teks) {
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}

// halaman hanya boleh dibuka oleh role tertentu
function wajib_login($role) {
    if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== $role) {
        header("Location: " . BASE_URL . "auth/login.php");
        exit;
    }
}

// pesan sekali tampil (flash message)
function pesan($tipe, $teks) {
    $_SESSION['pesan'] = [$tipe, $teks];
}

function ambil_pengaturan($pdo) {
    return $pdo->query("SELECT * FROM pengaturan WHERE id = 1")->fetch();
}

// warna badge sesuai status
function badge($status) {
    $warna = ['Menunggu' => 'warning', 'Diverifikasi' => 'info', 'Diterima' => 'success', 'Ditolak' => 'danger'];
    return '<span class="badge bg-' . ($warna[$status] ?? 'secondary') . '">' . e($status) . '</span>';
}

// Hasil Diterima/Ditolak baru boleh dilihat siswa kalau pengumuman sudah dibuka admin
function status_tampil($status, $set) {
    if (($status == 'Diterima' || $status == 'Ditolak') && !$set['pengumuman_dibuka']) {
        return 'Diverifikasi';
    }
    return $status;
}

// ubah status + catat riwayat (panggil di dalam transaksi)
function ubah_status($pdo, $id_pendaftaran, $status_baru, $catatan, $id_admin) {
    $q = $pdo->prepare("SELECT status FROM pendaftaran WHERE id_pendaftaran = ?");
    $q->execute([$id_pendaftaran]);
    $lama = $q->fetchColumn();

    $pdo->prepare("UPDATE pendaftaran SET status = ? WHERE id_pendaftaran = ?")
        ->execute([$status_baru, $id_pendaftaran]);
    $pdo->prepare("INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin) VALUES (?,?,?,?,?)")
        ->execute([$id_pendaftaran, $lama, $status_baru, $catatan, $id_admin]);
}
