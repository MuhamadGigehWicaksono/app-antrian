<?php
session_start();
include 'koneksi.php';

$nomor = null;
$nama  = '';
$poli  = '';
$error = '';

$daftarPoli = ['Umum', 'Gigi', 'Anak', 'Kandungan', 'Mata'];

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

$ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$hariIni = date('Y-m-d');

$sudahAmbil = isset($_SESSION['antrian_nomor']) &&
              isset($_SESSION['antrian_tanggal']) &&
              $_SESSION['antrian_tanggal'] === $hariIni;

// Cek rate limit per IP per hari
$stmtIP = $conn->prepare("SELECT COUNT(*) as total FROM rate_limit WHERE ip = ? AND tanggal = ?");
$stmtIP->bind_param("ss", $ip, $hariIni);
$stmtIP->execute();
$ipCount = $stmtIP->get_result()->fetch_assoc()['total'] ?? 0;
$batasIP = 999;

if (isset($_POST['ambil'])) {
  $nama = trim($_POST['nama'] ?? '');
  $poli = trim($_POST['poli'] ?? '');

  if ($sudahAmbil) {
    $error = 'Anda sudah mengambil nomor antrian hari ini.';
  } elseif ($ipCount >= $batasIP) {
    $error = "Batas pengambilan nomor dari perangkat ini sudah tercapai ($batasIP per hari).";
  } elseif (empty($nama) || strlen($nama) < 2) {
    $error = 'Nama tidak boleh kosong (minimal 2 karakter).';
  } elseif (!in_array($poli, $daftarPoli)) {
    $error = 'Poli tidak valid.';
  } else {
    // Nomor antrian dipisah per poli
    $stmt = $conn->prepare("SELECT MAX(nomor) as last FROM antrian WHERE poli = ? AND tanggal = ?");
    $stmt->bind_param("ss", $poli, $hariIni);
    $stmt->execute();
    $data  = $stmt->get_result()->fetch_assoc();
    $nomor = ($data['last'] ?? 0) + 1;

    $stmt2 = $conn->prepare("INSERT INTO antrian (nomor, nama, poli, tanggal) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("isss", $nomor, $nama, $poli, $hariIni);
    $stmt2->execute();

    // Catat rate limit
    $stmt3 = $conn->prepare("INSERT INTO rate_limit (ip, tanggal, poli) VALUES (?, ?, ?)");
    $stmt3->bind_param("sss", $ip, $hariIni, $poli);
    $stmt3->execute();

    $_SESSION['antrian_nomor']   = $nomor;
    $_SESSION['antrian_nama']    = $nama;
    $_SESSION['antrian_poli']    = $poli;
    $_SESSION['antrian_tanggal'] = $hariIni;
    header("Location: ambil.php");
    exit;
  }
}

if (isset($_SESSION['antrian_nomor']) && ($_SESSION['antrian_tanggal'] ?? '') === $hariIni) {
  $nomor = $_SESSION['antrian_nomor'];
  $nama  = $_SESSION['antrian_nama'];
  $poli  = $_SESSION['antrian_poli'] ?? '';

  // Verifikasi nomor masih ada di database
  $cekDB = $conn->prepare("SELECT id FROM antrian WHERE nomor = ? AND tanggal = ?");
  $cekDB->bind_param("is", $nomor, $hariIni);
  $cekDB->execute();
  if ($cekDB->get_result()->num_rows === 0) {
    // Data tidak ada di DB (mungkin sudah direset), bersihkan session
    unset($_SESSION['antrian_nomor'], $_SESSION['antrian_nama'], $_SESSION['antrian_poli'], $_SESSION['antrian_tanggal']);
    $nomor = null; $nama = ''; $poli = '';
  }
} elseif (isset($_SESSION['antrian_nomor'])) {
  unset($_SESSION['antrian_nomor'], $_SESSION['antrian_nama'], $_SESSION['antrian_poli'], $_SESSION['antrian_tanggal']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ambil Nomor — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
</head>
<body>

<div class="glass">

<?php if ($nomor === null && empty($error)): ?>

  <!-- FORM AMBIL NOMOR -->
  <div class="logo-mark">🎟️</div>
  <div class="title">Ambil Nomor Antrian</div>
  <div class="subtitle">Masukkan nama Anda untuk mendapatkan nomor antrian</div>

  <div class="divider"></div>

  <form method="post">
    <span class="label">Nama Lengkap</span>
    <input
      class="input"
      name="nama"
      placeholder="Contoh: Budi Santoso"
      autocomplete="name"
      value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
      required
      autofocus
    >

    <span class="label">Pilih Poli</span>
    <select class="input" name="poli" required>
      <option value="" disabled selected>-- Pilih poli tujuan --</option>
      <?php foreach ($daftarPoli as $p): ?>
        <option value="<?= $p ?>" <?= ($_POST['poli'] ?? '') === $p ? 'selected' : '' ?>>
          <?= poliIcon($p) ?> Poli <?= $p ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button class="btn btn-primary" name="ambil" style="margin-top:20px">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M12 5v14M5 12l7 7 7-7"/>
      </svg>
      Ambil Nomor Sekarang
    </button>
  </form>

  <a href="index.php" class="nav-link">← Kembali</a>

<?php elseif ($sudahAmbil && $nomor === null): ?>

  <!-- SUDAH AMBIL HARI INI -->
  <div class="logo-mark">✅</div>
  <div class="title">Sudah Ambil Nomor</div>
  <div class="subtitle">Anda sudah mengambil nomor antrian hari ini</div>

  <div class="alert alert-info" style="margin-top:16px">
    Satu perangkat hanya bisa mengambil 1 nomor antrian per hari.
    Silakan datang kembali besok.
  </div>

  <a href="index.php" class="btn btn-outline" style="text-decoration:none;margin-top:16px">← Beranda</a>

<?php elseif (!empty($error)): ?>

  <!-- ERROR STATE -->
  <div class="logo-mark">⚠️</div>
  <div class="title">Terjadi Kesalahan</div>
  <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
  <a href="ambil.php" class="btn btn-primary" style="text-decoration:none">Coba Lagi</a>

<?php else: ?>

  <!-- SUCCESS — TAMPIL NOMOR -->
  <div class="ticker-bar">
    <span class="ticker-live"></span>
    <span>Menunggu · Kami akan memberitahu Anda</span>
  </div>

  <div class="subtitle">Nomor antrian Anda</div>
  <div class="big-number" id="nomor-display"><?= str_pad($nomor, 3, '0', STR_PAD_LEFT) ?></div>
  <div class="title" style="font-size:18px"><?= htmlspecialchars($nama) ?></div>

  <?php if ($poli): ?>
  <div style="margin-top:10px">
    <span class="badge" style="background:rgba(14,165,233,0.12);border:1px solid rgba(14,165,233,0.25);color:#7dd3fc;font-size:13px;padding:6px 14px">
      <?= poliIcon($poli) ?> Poli <?= htmlspecialchars($poli) ?>
    </span>
  </div>
  <?php endif; ?>

  <div class="divider"></div>

  <div id="status-box" class="badge status-wait" style="font-size:13px;padding:10px 18px;margin:0 auto">
    <span class="dot dot-wait"></span>
    <span id="status-text">Sedang menunggu giliran</span>
  </div>

  <div class="alert alert-info" style="margin-top:20px;font-size:13px">
    💡 Tetap di halaman ini — notifikasi akan muncul otomatis saat Anda dipanggil.
    Browser akan membacakan nama Anda.
  </div>

  <a href="selesai_antrian.php" class="btn btn-outline" style="text-decoration:none;margin-top:16px">Selesai</a>

<?php endif; ?>

</div>

<?php if ($nomor !== null): ?>
<script>
const NOMOR = <?= $nomor ?>;
const NAMA  = <?= json_encode($nama) ?>;
let sudahNotif = false;

// ✅ Warm-up: browser butuh interaksi dulu sebelum TTS bisa jalan.
// Submit form = interaksi, jadi kita "unlock" speechSynthesis segera saat halaman load.
function warmUpTTS() {
  const silent = new SpeechSynthesisUtterance('');
  silent.volume = 0;
  speechSynthesis.speak(silent);
  speechSynthesis.cancel();
}
warmUpTTS();

// 🔔 Bel menggunakan Web Audio API — tidak perlu file eksternal
function bunyikanBel() {
  return new Promise(resolve => {
    try {
      const ctx  = new (window.AudioContext || window.webkitAudioContext)();
      const gain = ctx.createGain();
      gain.connect(ctx.destination);

      // Tiga nada bel: tinggi → rendah → tinggi
      const nada = [
        { freq: 880, start: 0,    dur: 0.25 },
        { freq: 659, start: 0.28, dur: 0.25 },
        { freq: 880, start: 0.56, dur: 0.4  },
      ];

      nada.forEach(({ freq, start, dur }) => {
        const osc = ctx.createOscillator();
        const g   = ctx.createGain();

        osc.type      = 'sine';
        osc.frequency.value = freq;

        // Fade in & out supaya tidak klik
        g.gain.setValueAtTime(0, ctx.currentTime + start);
        g.gain.linearRampToValueAtTime(0.6, ctx.currentTime + start + 0.05);
        g.gain.linearRampToValueAtTime(0, ctx.currentTime + start + dur);

        osc.connect(g);
        g.connect(ctx.destination);
        osc.start(ctx.currentTime + start);
        osc.stop(ctx.currentTime + start + dur + 0.05);
      });

      // Selesaikan promise setelah bel selesai (~1.1 detik)
      setTimeout(resolve, 1100);
    } catch(e) {
      resolve(); // Lanjut ke TTS walau bel gagal
    }
  });
}

async function bunyikanPanggilan() {
  // 1. Bunyikan bel dulu
  await bunyikanBel();

  // 2. Baru TTS
  speechSynthesis.cancel();
  setTimeout(() => {
    const msg = new SpeechSynthesisUtterance(
      `Pasien atas nama ${NAMA}, nomor antrian ${NOMOR}, silakan menuju ruang pemeriksaan.`
    );
    msg.lang   = 'id-ID';
    msg.rate   = 0.9;
    msg.pitch  = 1;
    msg.volume = 1;

    msg.onerror = () => {
      setTimeout(() => speechSynthesis.speak(msg), 500);
    };

    speechSynthesis.speak(msg);
  }, 200);
}

async function cekStatus() {
  try {
    const res  = await fetch("cek_status.php?nomor=" + NOMOR);
    const data = await res.json();

    if (data.status === "dipanggil" && !sudahNotif) {
      sudahNotif = true;

      // Update UI
      const box  = document.getElementById("status-box");
      const text = document.getElementById("status-text");
      box.className = "badge status-call";
      box.style.cssText += "font-size:13px;padding:10px 18px;margin:0 auto";
      text.textContent = "Anda dipanggil! Silakan masuk";

      // Bunyikan TTS
      bunyikanPanggilan();

      // Notifikasi browser
      if (Notification.permission === "granted") {
        new Notification("MedQueue 🔔", {
          body: `${NAMA} — Nomor ${NOMOR} dipanggil!`
        });
      }
    }
  } catch(e) { /* silent */ }
}

// Minta izin notifikasi
if ("Notification" in window && Notification.permission === "default") {
  Notification.requestPermission();
}

setInterval(cekStatus, 3000);
</script>
<?php endif; ?>

</body>
</html>