# 🏥 MedQueue
Sistem Antrian Klinik Berbasis Cloud

## 📌 Informasi Proyek
- **Mata Kuliah**: Cloud Computing
- **Teknologi**: Docker + LocalStack (AWS Emulator)
- **Jumlah Service**: 5 Service (PHP, MySQL, Redis, LocalStack, phpMyAdmin)
- **Cloud Emulator**: LocalStack (AWS S3)

---

## 📖 Deskripsi Aplikasi
MedQueue adalah sistem antrian klinik digital yang memungkinkan pasien mengambil nomor antrian secara online dan mendapatkan notifikasi otomatis saat dipanggil. :contentReference[oaicite:1]{index=1}  

Admin dapat mengelola antrian per poli, melihat riwayat harian, serta melakukan backup data ke AWS S3 melalui LocalStack.

---

## 🚀 Fitur Utama
- Ambil nomor antrian per poli (Umum, Gigi, Anak, Kandungan, Mata)
- Notifikasi suara otomatis (bell + Text-to-Speech)
- Dashboard admin real-time
- Display antrian untuk layar publik
- Riwayat antrian + grafik statistik
- Backup ke AWS S3 (LocalStack)
- Dark/Light mode + keamanan session & rate limiting

---

## 🏗️ Arsitektur Sistem
| Service | Teknologi | Fungsi |
|--------|----------|--------|
| Web | PHP 8.2 + Apache | Menjalankan aplikasi |
| Database | MySQL 8.0 | Menyimpan data |
| Realtime | Redis 7 | Update antrian |
| Cloud | LocalStack | Backup ke S3 |
| Admin DB | phpMyAdmin | Kelola database |

---

## ⚙️ Cara Menjalankan

### 🔧 Prasyarat
- Install Docker Desktop

---

### ▶️ Jalankan Aplikasi
```bash
docker compose up -d
