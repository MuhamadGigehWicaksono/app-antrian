<?php
require_once 'auth_check.php';
include 'koneksi.php';

$daftarPoli = ['Semua', 'Umum', 'Gigi', 'Anak', 'Kandungan', 'Mata'];
$poliAktif  = $_GET['poli'] ?? 'Semua';

function poliIcon($poli) {
  return match($poli) {
    'Umum'      => '🩺',
    'Gigi'      => '🦷',
    'Anak'      => '👶',
    'Kandungan' => '🤰',
    'Mata'      => '👁️',
    default     => '🏥',
  };
}

if ($poliAktif === 'Semua') {
  $result = $conn->query("SELECT * FROM antrian ORDER BY id ASC");
} else {
  $stmt = $conn->prepare("SELECT * FROM antrian WHERE poli = ? ORDER BY id ASC");
  $stmt->bind_param("s", $poliAktif);
  $stmt->execute();
  $result = $stmt->get_result();
}

$all       = [];
while ($row = $result->fetch_assoc()) $all[] = $row;

$total     = count($all);
$menunggu  = count(array_filter($all, fn($r) => $r['status'] === 'menunggu'));
$dipanggil = $total - $menunggu;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
  <style>
    body { align-items: flex-start; padding: 32px 16px; }
    .glass { max-width: 580px; }
    .header-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin-bottom: 4px;
    }
    .logout-btn {
      font-size: 12px;
      color: var(--text-secondary);
      text-decoration: none;
      padding: 6px 12px;
      border: 1px solid var(--glass-border);
      border-radius: 8px;
      transition: all .2s;
      white-space: nowrap;
    }
    .logout-btn:hover {
      color: var(--text-primary);
      border-color: rgba(255,255,255,.2);
    }
    .item-actions { display: flex; gap: 6px; margin-top: 0; }
    .delete-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 30px;
      height: 30px;
      border-radius: 8px;
      background: rgba(239,68,68,0.08);
      border: 1px solid rgba(239,68,68,0.2);
      color: #fca5a5;
      text-decoration: none;
      flex-shrink: 0;
      transition: all .2s;
    }
    .delete-btn:hover {
      background: rgba(239,68,68,0.2);
      border-color: rgba(239,68,68,0.45);
      color: #fee2e2;
    }
  </style>
</head>
<body>

<div class="glass">

  <!-- Header -->
  <div class="header-row">
    <div style="text-align:left">
      <div class="title">Dashboard Klinik</div>
      <div class="subtitle">Kelola antrian pasien secara real-time</div>
    </div>
    <a href="logout.php" class="logout-btn">Keluar</a>
  </div>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-value"><?= $total ?></div>
      <div class="stat-label">Total Pasien</div>
    </div>
    <div class="stat-card">
      <div class="stat-value" style="color:#fcd34d"><?= $menunggu ?></div>
      <div class="stat-label">Menunggu</div>
    </div>
    <div class="stat-card">
      <div class="stat-value" style="color:#6ee7b7"><?= $dipanggil ?></div>
      <div class="stat-label">Dipanggil</div>
    </div>
    <div class="stat-card">
      <div class="stat-value" style="color:#7dd3fc"><?= $menunggu > 0 ? '~' . ($menunggu * 5) . 'm' : '—' ?></div>
      <div class="stat-label">Est. Tunggu</div>
    </div>
  </div>

  <div class="ticker-bar" id="session-bar">
    <span class="ticker-live"></span>
    <span>Antrian aktif · <?= date('H:i') ?> WIB</span>
    <span style="margin-left:auto;color:var(--text-secondary)">
      Sesi: <span id="session-countdown" style="color:#7dd3fc;font-weight:500"></span>
    </span>
  </div>

  <!-- Filter Poli -->
  <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">
    <?php foreach ($daftarPoli as $p): ?>
      <?php $aktif = ($poliAktif === $p); ?>
      <a href="?poli=<?= urlencode($p) ?>" style="
        text-decoration:none;
        padding:5px 12px;
        border-radius:20px;
        font-size:12px;
        font-weight:500;
        border:1px solid <?= $aktif ? 'rgba(14,165,233,0.6)' : 'var(--glass-border)' ?>;
        background:<?= $aktif ? 'rgba(14,165,233,0.15)' : 'transparent' ?>;
        color:<?= $aktif ? '#7dd3fc' : 'var(--text-secondary)' ?>;
        transition:all .2s;
      "><?= $p === 'Semua' ? '🏥 Semua' : poliIcon($p) . ' ' . $p ?></a>
    <?php endforeach; ?>
  </div>

  <!-- Queue List -->
  <div class="container" id="antrian-list">
    <?php if (empty($all)): ?>
      <div class="empty-state">
        <div style="font-size:32px;margin-bottom:8px">🎉</div>
        <?= $poliAktif === 'Semua' ? 'Antrian kosong · Belum ada pasien' : "Tidak ada antrian Poli $poliAktif" ?>
      </div>
    <?php else: ?>
      <?php foreach ($all as $row): ?>
        <div class="item <?= $row['status'] === 'dipanggil' ? 'item-called' : '' ?>">

          <div class="item-number"><?= str_pad($row['nomor'], 3, '0', STR_PAD_LEFT) ?></div>

          <div class="item-info">
            <div class="item-name"><?= htmlspecialchars($row['nama']) ?></div>
            <div class="item-meta">
              <?= poliIcon($row['poli'] ?? 'Umum') ?> Poli <?= htmlspecialchars($row['poli'] ?? 'Umum') ?>
              · #<?= $row['nomor'] ?>
            </div>
          </div>

          <?php if ($row['status'] === 'menunggu'): ?>
            <span class="badge status-wait">
              <span class="dot dot-wait"></span>Menunggu
            </span>
          <?php else: ?>
            <span class="badge status-call">
              <span class="dot dot-call"></span>Dipanggil
            </span>
          <?php endif; ?>

          <a href="hapus_antrian.php?id=<?= $row['id'] ?>"
             onclick="return confirm('Hapus antrian <?= htmlspecialchars($row['nama']) ?> (#<?= $row['nomor'] ?>)?')"
             class="delete-btn" title="Hapus">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6M10 11v6M14 11v6M9 6V4h6v2"/>
            </svg>
          </a>

        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Footer Actions -->
  <div class="footer">
    <form action="panggil.php" style="flex:1">
      <input type="hidden" name="poli" value="<?= htmlspecialchars($poliAktif) ?>">
      <button class="btn btn-primary" <?= $menunggu === 0 ? 'disabled style="opacity:.4;cursor:not-allowed"' : '' ?>>
        <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        Panggil <?= $poliAktif !== 'Semua' ? 'Poli ' . $poliAktif : 'Berikutnya' ?>
      </button>
    </form>

    <a href="display.php" class="btn btn-outline" style="flex:1;text-decoration:none">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>
      </svg>
      Layar Display
    </a>

    <a href="riwayat.php" class="btn btn-outline" style="flex:0 0 auto;width:auto;padding:12px 16px;text-decoration:none" title="Riwayat Antrian">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M12 8v4l3 3M12 2a10 10 0 1 0 0 20A10 10 0 0 0 12 2z"/>
      </svg>
    </a>

    <a href="backup.php" class="btn btn-outline" style="flex:0 0 auto;width:auto;padding:12px 16px;text-decoration:none" title="Backup ke S3">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
        <polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
      </svg>
    </a>

    <a href="reset.php"
       onclick="return confirm('Reset semua data antrian? Tindakan ini tidak bisa dibatalkan.')"
       class="btn btn-danger"
       style="flex:0 0 auto;width:auto;padding:12px 16px;text-decoration:none">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6M10 11v6M14 11v6M9 6V4h6v2"/>
      </svg>
    </a>
  </div>

</div>

<script>
// Auto-refresh ringan tanpa full reload
setTimeout(() => location.reload(), 10000);

// ── SESSION COUNTDOWN TIMER ──
let sisa = <?= SESSION_TIMEOUT ?>;
const el  = document.getElementById('session-countdown');
const bar = document.getElementById('session-bar');

function formatWaktu(detik) {
  const m = Math.floor(detik / 60).toString().padStart(2, '0');
  const s = (detik % 60).toString().padStart(2, '0');
  return `${m}:${s}`;
}

// Warning modal
const modal = document.createElement('div');
modal.id = 'timeout-modal';
modal.style.cssText = `
  display:none;position:fixed;inset:0;z-index:9999;
  background:rgba(2,13,26,0.85);backdrop-filter:blur(8px);
  justify-content:center;align-items:center;
`;
modal.innerHTML = `
  <div style="
    background:rgba(8,20,40,0.95);border:1px solid rgba(245,158,11,0.3);
    border-radius:20px;padding:36px;max-width:380px;width:90%;text-align:center;
    box-shadow:0 0 0 1px rgba(245,158,11,0.1),0 32px 80px rgba(0,0,0,0.6);
  ">
    <div style="font-size:40px;margin-bottom:12px">⏰</div>
    <div style="font-size:20px;font-weight:600;color:#f0f6ff;margin-bottom:8px">Sesi Hampir Berakhir</div>
    <div style="font-size:14px;color:rgba(200,220,255,0.65);margin-bottom:24px">
      Anda akan otomatis logout dalam <b id="modal-countdown" style="color:#fcd34d">02:00</b>.<br>
      Klik tombol di bawah untuk tetap masuk.
    </div>
    <div style="display:flex;gap:10px">
      <button onclick="perpanjangSesi()" style="
        flex:1;padding:12px;border-radius:10px;border:none;cursor:pointer;
        background:linear-gradient(135deg,#0ea5e9,#0284c7);color:white;
        font-size:14px;font-weight:500;font-family:inherit;
      ">✅ Tetap Masuk</button>
      <a href="logout.php" style="
        flex:1;padding:12px;border-radius:10px;border:1px solid rgba(255,255,255,0.15);
        color:rgba(200,220,255,0.65);font-size:14px;font-weight:500;
        text-decoration:none;display:inline-flex;align-items:center;justify-content:center;
      ">Logout</a>
    </div>
  </div>
`;
document.body.appendChild(modal);

function tampilkanModal() {
  modal.style.display = 'flex';
}

function perpanjangSesi() {
  // Ping server untuk refresh session
  fetch('ping_session.php').then(() => {
    sisa = <?= SESSION_TIMEOUT ?>;
    modal.style.display = 'none';
    bar.style.borderColor = '';
    el.style.color = '#7dd3fc';
  });
}

const interval = setInterval(() => {
  sisa--;

  if (sisa <= 0) {
    clearInterval(interval);
    window.location.href = 'logout.php?reason=timeout';
    return;
  }

  el.textContent = formatWaktu(sisa);

  // 2 menit sebelum expired — tampilkan warning
  if (sisa === 120) {
    tampilkanModal();
  }

  // Update modal countdown jika modal terbuka
  if (modal.style.display === 'flex') {
    document.getElementById('modal-countdown').textContent = formatWaktu(sisa);
  }

  // Warna berubah saat mendekati expired
  if (sisa <= 300) {
    el.style.color = '#fcd34d'; // kuning < 5 menit
    bar.style.borderColor = 'rgba(245,158,11,0.3)';
  }
  if (sisa <= 120) {
    el.style.color = '#fca5a5'; // merah < 2 menit
    bar.style.borderColor = 'rgba(239,68,68,0.3)';
  }

}, 1000);

// Setiap ada aktivitas (klik/ketik), reset timer otomatis
['click','keydown','mousemove'].forEach(e => {
  document.addEventListener(e, () => {
    if (sisa > 120) { // hanya reset jika belum masuk warning zone
      fetch('ping_session.php');
      sisa = <?= SESSION_TIMEOUT ?>;
      el.style.color = '#7dd3fc';
      bar.style.borderColor = '';
    }
  }, { passive: true });
});
</script>

</body>
</html>