<?php
$nomor = null;

// Coba Redis, fallback ke DB jika Redis tidak ada
try {
  $redis = new Redis();
  $redis->connect('redis', 6379);
  $nomor = $redis->get('antrian_terakhir');
} catch (Exception $e) {
  include 'koneksi.php';
  $r = $conn->query("SELECT nomor FROM antrian WHERE status='dipanggil' ORDER BY id DESC LIMIT 1");
  if ($r && $row = $r->fetch_assoc()) $nomor = $row['nomor'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Display Antrian — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
  <style>
    body {
      background:
        radial-gradient(ellipse at 30% 30%, rgba(6,182,212,0.18) 0%, transparent 60%),
        radial-gradient(ellipse at 70% 70%, rgba(14,165,233,0.14) 0%, transparent 60%),
        linear-gradient(135deg, #020d1a 0%, #061225 100%);
    }
    .display-wrap {
      text-align: center;
      position: relative;
      z-index: 1;
      padding: 40px 20px;
    }
    .klinik-name {
      font-family: 'DM Serif Display', serif;
      font-size: 18px;
      color: rgba(200,220,255,0.5);
      letter-spacing: 0.3em;
      text-transform: uppercase;
      margin-bottom: 8px;
    }
    .now-serving {
      font-size: 13px;
      color: rgba(200,220,255,0.45);
      letter-spacing: 0.15em;
      text-transform: uppercase;
      margin-bottom: 0;
    }
    .display-number {
      font-family: 'DM Serif Display', serif;
      font-size: clamp(140px, 30vw, 240px);
      font-weight: 400;
      line-height: 0.9;
      background: linear-gradient(135deg, #bae6fd, #7dd3fc, #38bdf8, #0ea5e9);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      filter: drop-shadow(0 0 60px rgba(14,165,233,0.5));
      margin: 20px 0;
    }
    .display-number.empty {
      filter: none;
      background: none;
      -webkit-text-fill-color: rgba(200,220,255,0.15);
    }
    .call-label {
      font-size: 16px;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #6ee7b7;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
    }
    .pulse-ring {
      width: 10px; height: 10px;
      border-radius: 50%;
      background: #10b981;
      box-shadow: 0 0 0 0 rgba(16,185,129,0.4);
      animation: ring 1.5s ease-out infinite;
    }
    @keyframes ring {
      0%   { box-shadow: 0 0 0 0 rgba(16,185,129,0.5); }
      70%  { box-shadow: 0 0 0 14px rgba(16,185,129,0); }
      100% { box-shadow: 0 0 0 0 rgba(16,185,129,0); }
    }
    .clock {
      font-size: 14px;
      color: rgba(200,220,255,0.3);
      letter-spacing: 0.1em;
      margin-top: 32px;
    }
    /* Scanline overlay untuk efek display */
    body::after {
      content: '';
      position: fixed;
      inset: 0;
      background: repeating-linear-gradient(
        0deg,
        transparent,
        transparent 2px,
        rgba(0,0,0,0.03) 2px,
        rgba(0,0,0,0.03) 4px
      );
      pointer-events: none;
      z-index: 2;
    }
  </style>
</head>
<body>

<div class="display-wrap">

  <div class="klinik-name">🏥 Klinik Sehat</div>

  <div class="now-serving">Sedang dilayani</div>

  <div class="display-number <?= $nomor ? '' : 'empty' ?>" id="display-num">
    <?= $nomor ? str_pad($nomor, 3, '0', STR_PAD_LEFT) : '—' ?>
  </div>

  <?php if ($nomor): ?>
    <div class="call-label">
      <span class="pulse-ring"></span>
      Silakan menuju ruang pemeriksaan
    </div>
  <?php else: ?>
    <div class="call-label" style="color:rgba(200,220,255,0.3)">
      Menunggu panggilan pertama...
    </div>
  <?php endif; ?>

  <div class="clock" id="clock"></div>

</div>

<script>
// Jam real-time
function updateClock() {
  const now = new Date();
  document.getElementById('clock').textContent =
    now.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit', second:'2-digit' }) + ' WIB';
}
setInterval(updateClock, 1000);
updateClock();

let lastNum = localStorage.getItem('display_last');
const current = "<?= $nomor ?>";
let ttsUnlocked = localStorage.getItem('tts_unlocked') === '1';

function bunyikanBel() {
  return new Promise(resolve => {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();
      const nada = [
        { freq: 880, start: 0,    dur: 0.25 },
        { freq: 659, start: 0.28, dur: 0.25 },
        { freq: 880, start: 0.56, dur: 0.4  },
      ];
      nada.forEach(({ freq, start, dur }) => {
        const osc = ctx.createOscillator();
        const g   = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.value = freq;
        g.gain.setValueAtTime(0, ctx.currentTime + start);
        g.gain.linearRampToValueAtTime(0.6, ctx.currentTime + start + 0.05);
        g.gain.linearRampToValueAtTime(0, ctx.currentTime + start + dur);
        osc.connect(g);
        g.connect(ctx.destination);
        osc.start(ctx.currentTime + start);
        osc.stop(ctx.currentTime + start + dur + 0.05);
      });
      setTimeout(resolve, 1100);
    } catch(e) { resolve(); }
  });
}

async function bunyikanNomor() {
  await bunyikanBel();
  speechSynthesis.cancel();
  setTimeout(() => {
    const msg = new SpeechSynthesisUtterance(
      `Nomor antrian ${parseInt(current)} silakan masuk ke ruang pemeriksaan`
    );
    msg.lang   = 'id-ID';
    msg.rate   = 0.85;
    msg.volume = 1;
    speechSynthesis.speak(msg);
    localStorage.setItem('display_last', current);
  }, 200);
}

// Layar display biasanya dibuka sekali klik, setelah itu auto-refresh.
// Kita simpan flag bahwa TTS sudah di-unlock lewat klik pertama.
document.addEventListener('click', () => {
  ttsUnlocked = true;
  localStorage.setItem('tts_unlocked', '1');
  // Warm-up
  const s = new SpeechSynthesisUtterance('');
  s.volume = 0;
  speechSynthesis.speak(s);
  speechSynthesis.cancel();
}, { once: true });

// Saat auto-refresh, jika nomor berubah dan TTS sudah pernah di-unlock, langsung bunyi
if (current && current !== lastNum && ttsUnlocked) {
  bunyikanNomor();
} else if (current && current !== lastNum) {
  // Simpan dulu, akan berbunyi saat ada klik berikutnya
  localStorage.setItem('display_last', current);
}

// Auto-refresh tiap 5 detik
setTimeout(() => location.reload(), 5000);
</script>

</body>
</html>