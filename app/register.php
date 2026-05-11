<?php
include 'koneksi.php';

$error   = '';
$success = false;

if (isset($_POST['daftar'])) {
  $nama = trim($_POST['nama'] ?? '');
  $user = trim($_POST['username'] ?? '');
  $pass = $_POST['password'] ?? '';
  $pass2 = $_POST['password2'] ?? '';

  if (empty($nama) || empty($user) || empty($pass)) {
    $error = 'Semua kolom wajib diisi.';
  } elseif (strlen($user) < 4) {
    $error = 'Username minimal 4 karakter.';
  } elseif (strlen($pass) < 6) {
    $error = 'Password minimal 6 karakter.';
  } elseif ($pass !== $pass2) {
    $error = 'Konfirmasi password tidak cocok.';
  } else {
    // Cek apakah username sudah ada
    $cek = $conn->prepare("SELECT id FROM pasien WHERE username = ?");
    $cek->bind_param("s", $user);
    $cek->execute();
    $cek->store_result();

    if ($cek->num_rows > 0) {
      $error = 'Username sudah digunakan, pilih yang lain.';
    } else {
      $hash = password_hash($pass, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("INSERT INTO pasien (nama, username, password) VALUES (?, ?, ?)");
      $stmt->bind_param("sss", $nama, $user, $hash);
      $stmt->execute();

      header("Location: login_pasien.php?registered=1");
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Pasien — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>

<div class="glass">

  <div class="logo-mark">👤</div>
  <div class="title">Daftar Akun Pasien</div>
  <div class="subtitle">Buat akun untuk melacak antrian Anda</div>

  <?php if ($error): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="divider"></div>

  <form method="post">
    <span class="label">Nama Lengkap</span>
    <input class="input" name="nama" placeholder="Nama sesuai identitas"
      value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required autofocus>

    <span class="label">Username</span>
    <input class="input" name="username" placeholder="Minimal 4 karakter"
      value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" autocomplete="username" required>

    <span class="label">Password</span>
    <input class="input" type="password" name="password" placeholder="Minimal 6 karakter"
      autocomplete="new-password" required>

    <span class="label">Konfirmasi Password</span>
    <input class="input" type="password" name="password2" placeholder="Ulangi password"
      autocomplete="new-password" required>

    <button class="btn btn-primary" name="daftar" style="margin-top:20px">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
        <line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>
      </svg>
      Daftar Sekarang
    </button>
  </form>

  <div class="divider"></div>

  <div style="font-size:13px;color:var(--text-secondary)">
    Sudah punya akun?
    <a href="login_pasien.php" style="color:#7dd3fc;text-decoration:none"> Masuk di sini</a>
  </div>

</div>

</body>
</html>