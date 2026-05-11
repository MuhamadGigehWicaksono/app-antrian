<?php
// auth_check.php — include di semua halaman admin
// Timeout: 30 menit tidak aktif → otomatis logout

const SESSION_TIMEOUT = 1800; // 30 menit dalam detik

session_start();

if (!isset($_SESSION['login'])) {
  header("Location: login.php?reason=not_logged_in");
  exit;
}

// Cek apakah session sudah expired
if (isset($_SESSION['last_activity'])) {
  $idle = time() - $_SESSION['last_activity'];
  if ($idle > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    header("Location: login.php?reason=timeout");
    exit;
  }
}

// Perbarui waktu aktivitas terakhir
$_SESSION['last_activity'] = time();
$sisaDetik = SESSION_TIMEOUT - (time() - ($_SESSION['last_activity'] ?? time()));