<?php
$conn = new mysqli("db", "root", "root", "antrian_db");
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
  http_response_code(500);
  die(json_encode(['error' => 'Koneksi database gagal']));
}