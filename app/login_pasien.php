<?php
session_start();
include 'koneksi.php';

$error = '';

if (isset($_POST['login'])) {
  $user = trim($_POST['username'] ?? '');
  $pass = $_POST['password'] ?? '';

  $stmt = $conn->prepare("SELECT * FROM pasien WHERE username = ?");
  $stmt->bind_param("s", $user);
  $stmt->execute();
  $res  = $stmt->get_result();
  $data = $res->fetch_assoc();

  // Support password_hash (baru) & md5 (lama)
  $valid = $data && (
    password_verify($pass, $data['password']) ||
    md5($pass) === $data['password']
  );

  if ($valid) {
    $_SESSION['pasien'] = $data;
    header("Location: pasien.php");
    exit;
  } else {
    $error = 'Username atau password salah.';
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Pasien — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>

<div class="glass">

  <div class="logo-mark">💊</div>
  <div class="title">Masuk Akun Pasien</div>
  <div class="subtitle">Pantau status antrian Anda</div>

  <?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success">✅ Akun berhasil dibuat! Silakan masuk.</div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-warning">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="divider"></div>

  <form method="post">
    <span class="label">Username</span>
    <input class="input" name="username"
      placeholder="Masukkan username"
      value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
      autocomplete="username" required autofocus>

    <span class="label">Password</span>
    <input class="input" type="password" name="password"
      placeholder="Masukkan password"
      autocomplete="current-password" required>

    <button class="btn btn-primary" name="login" style="margin-top:20px">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
      </svg>
      Masuk
    </button>
  </form>

  <div class="divider"></div>

  <div style="font-size:13px;color:var(--text-secondary)">
    Belum punya akun?
    <a href="register.php" style="color:#7dd3fc;text-decoration:none"> Daftar gratis</a>
  </div>

  <a href="index.php" class="nav-link">← Kembali ke beranda</a>

</div>

</body>
</html>