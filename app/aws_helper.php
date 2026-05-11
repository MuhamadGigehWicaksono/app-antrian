<?php
// aws_helper.php — helper untuk integrasi LocalStack
// Digunakan untuk backup data antrian ke S3 (emulasi AWS)

function getS3Client() {
  // Cek apakah AWS SDK tersedia
  $autoload = __DIR__ . '/vendor/autoload.php';
  if (!file_exists($autoload)) return null;

  require_once $autoload;

  return new Aws\S3\S3Client([
    'version'                 => 'latest',
    'region'                  => 'us-east-1',
    'endpoint'                => 'http://localstack:4566',
    'use_path_style_endpoint' => true,
    'credentials'             => [
      'key'    => 'test',
      'secret' => 'test',
    ],
  ]);
}

function backupAntrian($conn) {
  $s3 = getS3Client();
  if (!$s3) return ['ok' => false, 'msg' => 'AWS SDK belum terinstall'];

  try {
    // Ambil semua data antrian hari ini
    $tanggal = date('Y-m-d');
    $result  = $conn->query("SELECT * FROM antrian WHERE tanggal = '$tanggal' ORDER BY id ASC");
    $data    = [];
    while ($row = $result->fetch_assoc()) {
      $data[] = $row;
    }

    $json     = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $filename = "backup/antrian-$tanggal.json";

    $s3->putObject([
      'Bucket' => 'medqueue-backup',
      'Key'    => $filename,
      'Body'   => $json,
      'ContentType' => 'application/json',
    ]);

    return ['ok' => true, 'msg' => "Backup berhasil: $filename", 'jumlah' => count($data)];
  } catch (Exception $e) {
    return ['ok' => false, 'msg' => 'Backup gagal: ' . $e->getMessage()];
  }
}

function listBackup() {
  $s3 = getS3Client();
  if (!$s3) return [];

  try {
    $result  = $s3->listObjects(['Bucket' => 'medqueue-backup']);
    $objects = $result->get('Contents') ?? [];
    return array_map(fn($o) => [
      'key'      => $o['Key'],
      'size'     => round($o['Size'] / 1024, 2) . ' KB',
      'modified' => $o['LastModified']->format('d M Y H:i'),
    ], $objects);
  } catch (Exception $e) {
    return [];
  }
}

function getBackupContent($key) {
  $s3 = getS3Client();
  if (!$s3) return null;

  try {
    $result = $s3->getObject(['Bucket' => 'medqueue-backup', 'Key' => $key]);
    return json_decode($result['Body'], true);
  } catch (Exception $e) {
    return null;
  }
}