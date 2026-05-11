<?php
require_once 'auth_check.php';

include 'koneksi.php';

$result = $conn->query("SELECT * FROM antrian WHERE status='menunggu' ORDER BY id ASC LIMIT 1");
$data   = $result->fetch_assoc();

if ($data) {
  $id    = intval($data['id']);
  $nomor = intval($data['nomor']);

  $stmt = $conn->prepare("UPDATE antrian SET status='dipanggil', waktu_panggil=NOW() WHERE id=?");
  $stmt->bind_param("i", $id);
  $stmt->execute();

  // Update Redis
  try {
    $redis = new Redis();
    $redis->connect('redis', 6379);
    $redis->set("antrian_terakhir", $nomor);
  } catch (Exception $e) {
    // Redis tidak tersedia, lanjutkan tanpa error
  }
}

header("Location: admin.php");
exit;