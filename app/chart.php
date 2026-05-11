<?php
include 'koneksi.php';

header('Content-Type: application/json');

$result = $conn->query("
  SELECT status, COUNT(*) as total 
  FROM antrian 
  GROUP BY status
");

$label = [];
$data  = [];

while ($row = $result->fetch_assoc()) {
  $label[] = $row['status'];
  $data[]  = (int) $row['total'];
}

echo json_encode(['label' => $label, 'data' => $data]);