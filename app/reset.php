<?php
require_once 'auth_check.php';

include 'koneksi.php';

// Hanya proses jika ada konfirmasi POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {

  // Snapshot statistik hari ini ke riwayat_harian sebelum dihapus
  $snap = $conn->query("
    SELECT 
      tanggal,
      COUNT(*) as total,
      SUM(status='dipanggil') as dipanggil,
      SUM(status='menunggu')  as menunggu
    FROM antrian
    GROUP BY tanggal
  ");
  while ($s = $snap->fetch_assoc()) {
    $st = $conn->prepare("
      INSERT INTO riwayat_harian (tanggal, total, dipanggil, menunggu)
      VALUES (?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE
        total     = VALUES(total),
        dipanggil = VALUES(dipanggil),
        menunggu  = VALUES(menunggu)
    ");
    $st->bind_param("siii", $s['tanggal'], $s['total'], $s['dipanggil'], $s['menunggu']);
    $st->execute();
  }

  $conn->query("DELETE FROM antrian");

  // Reset Redis juga
  try {
    $redis = new Redis();
    $redis->connect('redis', 6379);
    $redis->del("antrian_terakhir");
  } catch (Exception $e) {}

  header("Location: admin.php?reset=1");
  exit;
}

header("Location: admin.php");
exit;