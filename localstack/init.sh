#!/bin/bash
# Dijalankan otomatis saat LocalStack siap

echo "=== Inisialisasi LocalStack MedQueue ==="

# Buat S3 bucket untuk backup antrian
awslocal s3 mb s3://medqueue-backup
awslocal s3 mb s3://medqueue-logs

echo "✅ S3 bucket 'medqueue-backup' berhasil dibuat"
echo "✅ S3 bucket 'medqueue-logs' berhasil dibuat"

# Verifikasi
awslocal s3 ls

echo "=== LocalStack siap ==="