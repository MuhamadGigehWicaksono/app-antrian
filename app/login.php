<?php
session_start();

// Bersihkan session pasien jika ada
unset($_SESSION['pasien']);

$error = '';

if (isset($_POST['login'])) {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';

  // TODO: Ganti dengan password hash di production
  if ($username === 'admin' && $password === '123') {
    $_SESSION['login'] = true;
    $_SESSION['login_time'] = time();
    header("Location: admin.php");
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
  <title>Login Admin — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>

<div class="glass">

  <div class="logo-mark">🔐</div>
  <div class="title">Masuk Admin</div>
  <div class="subtitle">Dashboard pengelolaan antrian klinik</div>

  <?php if (isset($_GET['reason'])): ?>
    <div class="alert <?= $_GET['reason'] === 'timeout' ? 'alert-warning' : 'alert-info' ?>">
      <?= $_GET['reason'] === 'timeout'
        ? '⏰ Sesi Anda telah berakhir karena tidak aktif. Silakan login kembali.'
        : '🔒 Anda harus login terlebih dahulu.' ?>
    </div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-warning" style="margin-top:16px">
      ⚠️ <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <div class="divider"></div>

  <form method="post" autocomplete="off">
    <span class="label">Username</span>
    <input
      class="input"
      name="username"
      placeholder="Masukkan username"
      value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
      autocomplete="username"
      required
    >

    <span class="label">Password</span>
    <input
      class="input"
      name="password"
      type="password"
      placeholder="Masukkan password"
      autocomplete="current-password"
      required
    >

    <button class="btn btn-primary" name="login" style="margin-top:20px">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
      </svg>
      Masuk
    </button>
  </form>

  <a href="index.php" class="nav-link">← Kembali ke beranda</a>

</div>

</body>
</html>