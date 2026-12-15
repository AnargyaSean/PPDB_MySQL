<?php
require_once '../config/database.php';
$judul = 'Registrasi';
$error = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $konf  = $_POST['konfirmasi'] ?? '';

    if ($nama == '') $error[] = 'Nama lengkap wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error[] = 'Format email tidak valid.';
    if (strlen($pass) < 6) $error[] = 'Password minimal 6 karakter.';
    if ($pass !== $konf) $error[] = 'Konfirmasi password tidak sama.';

    // email harus unik
    if (!$error) {
        $cek = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
        $cek->execute([$email]);
        if ($cek->fetch()) $error[] = 'Email sudah terdaftar.';
    }

    if (!$error) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?,?,?, 'siswa')")
            ->execute([$nama, $email, $hash]);
        pesan('success', 'Registrasi berhasil, silakan login.');
        header("Location: login.php");
        exit;
    }
}
include '../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5">
<div class="card"><div class="card-body">
  <h4 class="mb-3">Registrasi Akun</h4>
  <?php foreach ($error as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <div class="mb-3"><label class="form-label">Nama Lengkap</label>
      <input type="text" name="nama" class="form-control" value="<?= e($_POST['nama'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Konfirmasi Password</label>
      <input type="password" name="konfirmasi" class="form-control" required></div>
    <button class="btn btn-primary w-100">Daftar</button>
  </form>
</div></div></div></div>
<?php include '../includes/footer.php'; ?>
