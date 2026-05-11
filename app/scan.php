<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Scan QR — MedQueue</title>
  <link rel="stylesheet" href="style.css">
  <script src="theme.js"></script>
  <script src="https://unpkg.com/html5-qrcode"></script>
  <style>
    #reader {
      width: 280px;
      margin: 16px auto;
      border-radius: 12px;
      overflow: hidden;
      border: 1px solid rgba(14,165,233,0.2);
    }
    #reader video { border-radius: 12px; }
  </style>
</head>
<body>

<div class="glass">

  <div class="logo-mark">📱</div>
  <div class="title">Scan QR Pasien</div>
  <div class="subtitle">Arahkan kamera ke QR Code kartu pasien</div>

  <div id="reader"></div>

  <div class="divider"></div>

  <form action="ambil.php" method="post">

    <span class="label">Hasil Scan QR</span>
    <input class="input" id="hasil" name="qr" placeholder="QR Code akan muncul di sini" readonly>

    <span class="label">Nama Pasien</span>
    <input class="input" name="nama" placeholder="Nama lengkap pasien" required>

    <span class="label">Pilih Poli</span>
    <select class="input" name="poli">
      <option value="Umum">Poli Umum</option>
      <option value="Gigi">Poli Gigi</option>
      <option value="Anak">Poli Anak</option>
      <option value="Kandungan">Poli Kandungan</option>
      <option value="Mata">Poli Mata</option>
    </select>

    <button class="btn btn-primary" style="margin-top:20px">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path d="M12 5v14M5 12l7 7 7-7"/>
      </svg>
      Ambil Nomor Antrian
    </button>
  </form>

  <a href="index.php" class="nav-link">← Kembali</a>

</div>

<script>
function onScanSuccess(decodedText) {
  document.getElementById('hasil').value = decodedText;

  // Feedback visual
  document.getElementById('hasil').style.borderColor = 'rgba(16,185,129,0.5)';
  document.getElementById('hasil').style.boxShadow = '0 0 0 3px rgba(16,185,129,0.12)';
}

const html5QrCode = new Html5Qrcode("reader");

html5QrCode.start(
  { facingMode: "environment" },
  { fps: 10, qrbox: 220 },
  onScanSuccess
).catch(err => {
  document.getElementById('reader').innerHTML =
    '<div style="padding:20px;font-size:13px;color:rgba(200,220,255,0.5)">Kamera tidak tersedia atau izin ditolak</div>';
});
</script>

</body>
</html>