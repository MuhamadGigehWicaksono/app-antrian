<?php
require_once 'auth_check.php';

include 'koneksi.php';

$id = intval($_GET['id'] ?? 0);

if ($id > 0) {
  $stmt = $conn->prepare("DELETE FROM antrian WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
}

header("Location: admin.php");
exit;