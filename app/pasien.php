<?php
session_start();

$nama = 'Pasien';
if (isset($_SESSION['pasien']['nama'])) {
  $nama = $_SESSION['pasien']['nama'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Layanan Pasien — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>

<div class="glass">

  <div class="ticker-bar" style="justify-content:space-between">
    <span style="display:flex;align-items:center;gap:8px">
      <span class="ticker-live"></span>Sistem aktif
    </span>
    <a href="logout_pasien.php" style="color:var(--text-secondary);font-size:12px;text-decoration:none">Keluar</a>
  </div>

  <div class="logo-mark">👋</div>
  <div class="title">Halo, <?= htmlspecialchars($nama) ?>!</div>
  <div class="subtitle">Apa yang ingin Anda lakukan?</div>

  <div class="divider"></div>

  <a href="ambil.php" class="btn btn-primary" style="text-decoration:none">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 12h8M12 8v8"/>
    </svg>
    Ambil Nomor Antrian
  </a>

  <a href="display.php" class="btn btn-secondary" style="text-decoration:none">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
    </svg>
    Lihat Display Antrian
  </a>

  <a href="scan.php" class="btn btn-outline" style="text-decoration:none">
    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>
      <rect x="7" y="7" width="10" height="10" rx="1"/>
    </svg>
    Scan QR Code
  </a>

</div>

</body>
</html>