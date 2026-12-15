<?php
require_once '../config/database.php';
$judul = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($pass, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['role']    = $user['role'];

        // arahkan sesuai role
        if ($user['role'] == 'admin') {
            header("Location: ../admin/dashboard.php");
        } else {
            header("Location: ../siswa/dashboard.php");
        }
        exit;
    }
    $error = 'Email atau password salah.';
}
include '../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-4">
<div class="card"><div class="card-body">
  <h4 class="mb-3">Login</h4>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3"><label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required></div>
    <button class="btn btn-primary w-100">Login</button>
  </form>
  <p class="mt-3 mb-0 text-center">Belum punya akun? <a href="register.php">Registrasi</a></p>
</div></div></div></div>
<?php include '../includes/footer.php'; ?>
