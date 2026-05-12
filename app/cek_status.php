<?php
header('Content-Type: application/json');
include 'koneksi.php';

$nomor   = intval($_GET['nomor'] ?? 0);
$hariIni = date('Y-m-d');

if ($nomor <= 0) {
  echo json_encode(['error' => 'Nomor tidak valid']);
  exit;
}

$stmt = $conn->prepare("SELECT status FROM antrian WHERE nomor = ? AND tanggal = ?");
$stmt->bind_param("is", $nomor, $hariIni);
$stmt->execute();
$res  = $stmt->get_result();
$data = $res->fetch_assoc();

echo json_encode($data ?? ['status' => 'tidak_ditemukan']);``