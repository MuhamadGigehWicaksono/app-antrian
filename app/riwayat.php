<?php
require_once 'auth_check.php';
include 'koneksi.php';

// Filter tanggal — default 7 hari terakhir
$dari  = $_GET['dari']  ?? date('Y-m-d', strtotime('-6 days'));
$sampai = $_GET['sampai'] ?? date('Y-m-d');

// Validasi format tanggal
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari))   $dari   = date('Y-m-d', strtotime('-6 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');

// Statistik per hari dalam rentang
$stmt = $conn->prepare("
  SELECT 
    tanggal,
    COUNT(*) as total,
    SUM(status = 'dipanggil') as dipanggil,
    SUM(status = 'menunggu')  as menunggu
  FROM antrian
  WHERE tanggal BETWEEN ? AND ?
  GROUP BY tanggal
  ORDER BY tanggal DESC
");
$stmt->bind_param("ss", $dari, $sampai);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Ringkasan total
$totalPasien   = array_sum(array_column($rows, 'total'));
$totalDipanggil = array_sum(array_column($rows, 'dipanggil'));

// Data untuk chart (urut asc)
$chartRows   = array_reverse($rows);
$chartLabels = json_encode(array_map(fn($r) => date('d/m', strtotime($r['tanggal'])), $chartRows));
$chartTotal  = json_encode(array_map(fn($r) => (int)$r['total'], $chartRows));
$chartDipanggil = json_encode(array_map(fn($r) => (int)$r['dipanggil'], $chartRows));

// Detail pasien untuk tanggal yang dipilih
$detailTanggal = $_GET['detail'] ?? null;
$detailRows    = [];
if ($detailTanggal && preg_match('/^\d{4}-\d{2}-\d{2}$/', $detailTanggal)) {
  $stmt2 = $conn->prepare("
    SELECT nomor, nama, status, waktu_panggil
    FROM antrian
    WHERE tanggal = ?
    ORDER BY nomor ASC
  ");
  $stmt2->bind_param("s", $detailTanggal);
  $stmt2->execute();
  $detailRows = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Antrian — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    body { align-items: flex-start; padding: 32px 16px; }
    .glass { max-width: 640px; }

    .filter-row {
      display: flex;
      gap: 10px;
      align-items: flex-end;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }
    .filter-row .input { margin-top: 0; width: auto; flex: 1; min-width: 130px; }
    .filter-row .btn  { margin-top: 0; width: auto; padding: 12px 20px; flex-shrink: 0; }

    .chart-wrap {
      background: var(--glass-surface);
      border: 1px solid var(--glass-border);
      border-radius: 14px;
      padding: 16px;
      margin-bottom: 20px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
    }
    thead th {
      text-align: left;
      padding: 8px 12px;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.07em;
      color: var(--text-secondary);
      border-bottom: 1px solid var(--glass-border);
    }
    tbody td {
      padding: 10px 12px;
      border-bottom: 1px solid rgba(255,255,255,0.04);
      color: var(--text-primary);
      vertical-align: middle;
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover td { background: var(--glass-surface); }

    .detail-link {
      font-size: 11px;
      color: #7dd3fc;
      text-decoration: none;
      padding: 3px 8px;
      border: 1px solid rgba(14,165,233,0.25);
      border-radius: 6px;
      transition: all .2s;
    }
    .detail-link:hover {
      background: rgba(14,165,233,0.1);
      border-color: rgba(14,165,233,0.5);
    }

    .detail-box {
      background: var(--glass-surface);
      border: 1px solid var(--glass-border);
      border-radius: 14px;
      padding: 16px;
      margin-top: 20px;
    }
    .detail-title {
      font-size: 13px;
      font-weight: 600;
      color: var(--text-secondary);
      margin-bottom: 12px;
      text-transform: uppercase;
      letter-spacing: 0.07em;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      color: var(--text-secondary);
      text-decoration: none;
      margin-bottom: 20px;
      transition: color .2s;
    }
    .back-btn:hover { color: var(--text-primary); }

    .empty-table {
      text-align: center;
      padding: 32px;
      color: var(--text-secondary);
      font-size: 13px;
    }
  </style>
</head>
<body>

<div class="glass">

  <a href="admin.php" class="back-btn">
    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path d="M19 12H5M12 5l-7 7 7 7"/>
    </svg>
    Kembali ke Dashboard
  </a>

  <div class="title">📊 Riwayat Antrian</div>
  <div class="subtitle">Statistik harian & detail pasien per tanggal</div>

  <!-- Ringkasan -->
  <div class="stats-grid" style="margin:20px 0 16px">
    <div class="stat-card">
      <div class="stat-value"><?= $totalPasien ?></div>
      <div class="stat-label">Total Pasien</div>
    </div>
    <div class="stat-card">
      <div class="stat-value" style="color:#6ee7b7"><?= $totalDipanggil ?></div>
      <div class="stat-label">Dilayani</div>
    </div>
    <div class="stat-card">
      <div class="stat-value" style="color:#7dd3fc"><?= count($rows) ?></div>
      <div class="stat-label">Hari Aktif</div>
    </div>
    <div class="stat-card">
      <div class="stat-value" style="color:#fcd34d">
        <?= count($rows) > 0 ? round($totalPasien / count($rows)) : 0 ?>
      </div>
      <div class="stat-label">Rata-rata/Hari</div>
    </div>
  </div>

  <!-- Filter tanggal -->
  <form method="get" class="filter-row">
    <input class="input" type="date" name="dari"   value="<?= $dari ?>"   max="<?= date('Y-m-d') ?>">
    <input class="input" type="date" name="sampai" value="<?= $sampai ?>" max="<?= date('Y-m-d') ?>">
    <?php if ($detailTanggal): ?>
      <input type="hidden" name="detail" value="<?= htmlspecialchars($detailTanggal) ?>">
    <?php endif; ?>
    <button class="btn btn-primary">Tampilkan</button>
  </form>

  <!-- Chart -->
  <?php if (!empty($rows)): ?>
  <div class="chart-wrap">
    <canvas id="chartAntrian" height="140"></canvas>
  </div>
  <?php endif; ?>

  <!-- Tabel per hari -->
  <?php if (empty($rows)): ?>
    <div class="empty-table">
      📭 Tidak ada data pada rentang tanggal ini
    </div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Tanggal</th>
        <th>Total</th>
        <th>Dipanggil</th>
        <th>Menunggu</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= date('d M Y', strtotime($r['tanggal'])) ?></td>
          <td><b><?= $r['total'] ?></b></td>
          <td style="color:#6ee7b7"><?= $r['dipanggil'] ?></td>
          <td style="color:#fcd34d"><?= $r['menunggu'] ?></td>
          <td>
            <a href="?dari=<?= $dari ?>&sampai=<?= $sampai ?>&detail=<?= $r['tanggal'] ?>"
               class="detail-link">Detail</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <!-- Detail pasien per tanggal -->
  <?php if ($detailTanggal && !empty($detailRows)): ?>
  <div class="detail-box">
    <div class="detail-title">
      Detail Pasien — <?= date('d M Y', strtotime($detailTanggal)) ?>
      <span style="float:right;font-weight:400"><?= count($detailRows) ?> pasien</span>
    </div>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Nama</th>
          <th>Status</th>
          <th>Waktu Panggil</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($detailRows as $d): ?>
          <tr>
            <td><?= str_pad($d['nomor'], 3, '0', STR_PAD_LEFT) ?></td>
            <td><?= htmlspecialchars($d['nama']) ?></td>
            <td>
              <?php if ($d['status'] === 'dipanggil'): ?>
                <span class="badge status-call" style="font-size:11px">
                  <span class="dot dot-call"></span>Dipanggil
                </span>
              <?php else: ?>
                <span class="badge status-wait" style="font-size:11px">
                  <span class="dot dot-wait"></span>Menunggu
                </span>
              <?php endif; ?>
            </td>
            <td style="color:var(--text-secondary);font-size:12px">
              <?= $d['waktu_panggil'] ? date('H:i', strtotime($d['waktu_panggil'])) : '—' ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php elseif ($detailTanggal): ?>
  <div class="detail-box">
    <div class="empty-table">Tidak ada data untuk tanggal ini</div>
  </div>
  <?php endif; ?>

</div>

<?php if (!empty($rows)): ?>
<script>
const ctx = document.getElementById('chartAntrian').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= $chartLabels ?>,
    datasets: [
      {
        label: 'Total Pasien',
        data: <?= $chartTotal ?>,
        backgroundColor: 'rgba(14,165,233,0.3)',
        borderColor: '#0ea5e9',
        borderWidth: 2,
        borderRadius: 6,
      },
      {
        label: 'Dipanggil',
        data: <?= $chartDipanggil ?>,
        backgroundColor: 'rgba(16,185,129,0.25)',
        borderColor: '#10b981',
        borderWidth: 2,
        borderRadius: 6,
      }
    ]
  },
  options: {
    responsive: true,
    plugins: {
      legend: {
        labels: { color: 'rgba(200,220,255,0.7)', font: { size: 12 } }
      }
    },
    scales: {
      x: {
        ticks: { color: 'rgba(200,220,255,0.5)', font: { size: 11 } },
        grid:  { color: 'rgba(255,255,255,0.04)' }
      },
      y: {
        ticks: { color: 'rgba(200,220,255,0.5)', font: { size: 11 }, stepSize: 1 },
        grid:  { color: 'rgba(255,255,255,0.04)' },
        beginAtZero: true
      }
    }
  }
});
</script>
<?php endif; ?>

</body>
</html>