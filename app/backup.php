<?php
require_once 'auth_check.php';
include 'koneksi.php';
include 'aws_helper.php';

$pesan  = null;
$status = null;

// Proses backup
if (isset($_POST['backup'])) {
  $hasil  = backupAntrian($conn);
  $pesan  = $hasil['msg'];
  $status = $hasil['ok'] ? 'success' : 'warning';
}

$daftarBackup = listBackup();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Backup S3 — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
  <style>
    body { align-items: flex-start; padding: 32px 16px; }
    .glass { max-width: 600px; }
    .back-btn {
      display: inline-flex; align-items: center; gap: 6px;
      font-size: 13px; color: var(--text-secondary);
      text-decoration: none; margin-bottom: 20px; transition: color .2s;
    }
    .back-btn:hover { color: var(--text-primary); }
    table { width: 100%; border-collapse: collapse; font-size: 13px; margin-top: 12px; }
    thead th {
      text-align: left; padding: 8px 12px;
      font-size: 11px; text-transform: uppercase;
      letter-spacing: 0.07em; color: var(--text-secondary);
      border-bottom: 1px solid var(--glass-border);
    }
    tbody td {
      padding: 10px 12px;
      border-bottom: 1px solid rgba(255,255,255,0.04);
      color: var(--text-primary);
    }
    tbody tr:last-child td { border-bottom: none; }
    .service-badge {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 12px; border-radius: 20px; font-size: 12px;
      background: rgba(14,165,233,0.1);
      border: 1px solid rgba(14,165,233,0.25);
      color: #7dd3fc; margin-bottom: 16px;
    }
  </style>
</head>
<body>

<div class="glass">

  <a href="admin.php" class="back-btn">
    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M19 12H5M12 5l-7 7 7-7"/>
    </svg>
    Kembali ke Dashboard
  </a>

  <div class="logo-mark">☁️</div>
  <div class="title">Backup ke Cloud S3</div>
  <div class="subtitle">Data antrian dibackup ke AWS S3 via LocalStack</div>

  <div class="service-badge">
    <span style="width:7px;height:7px;border-radius:50%;background:#10b981;display:inline-block"></span>
    LocalStack · AWS S3 Emulator · port 4566
  </div>

  <?php if ($pesan): ?>
    <div class="alert alert-<?= $status ?>"><?= htmlspecialchars($pesan) ?></div>
  <?php endif; ?>

  <div class="divider"></div>

  <!-- Tombol backup -->
  <form method="post">
    <button class="btn btn-primary" name="backup">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
        <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
      </svg>
      Backup Data Antrian Hari Ini ke S3
    </button>
  </form>

  <div class="divider"></div>

  <!-- Daftar backup -->
  <div style="font-size:13px;font-weight:600;color:var(--text-secondary);
    text-transform:uppercase;letter-spacing:0.07em;margin-bottom:4px">
    File Backup di S3
  </div>

  <?php if (empty($daftarBackup)): ?>
    <div class="empty-state" style="padding:24px">
      📭 Belum ada file backup
    </div>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>File</th>
          <th>Ukuran</th>
          <th>Waktu</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($daftarBackup as $b): ?>
          <tr>
            <td style="font-family:monospace;font-size:12px">
              <?= htmlspecialchars(basename($b['key'])) ?>
            </td>
            <td style="color:var(--text-secondary)"><?= $b['size'] ?></td>
            <td style="color:var(--text-secondary)"><?= $b['modified'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <div class="alert alert-info" style="margin-top:20px;font-size:12px">
    💡 Data backup disimpan di bucket <code>medqueue-backup</code> pada LocalStack
    (emulasi AWS S3). Dapat diakses di <code>http://localhost:4566</code>
  </div>

</div>

</body>
</html>