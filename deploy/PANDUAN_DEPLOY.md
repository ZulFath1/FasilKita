# Panduan Deploy FasilKita (Ubuntu 26.04)

## 1. Siapkan Ubuntu
**WSL 2 (Windows):** buka PowerShell, lihat nama distro dengan `wsl --list --online`, lalu pasang Ubuntu 26.04 dengan `wsl --install -d <nama>`.
Pastikan `/etc/wsl.conf` di dalam Ubuntu berisi:

```
[boot]
systemd=true
```

Setelah mengubahnya, jalankan `wsl --shutdown` di PowerShell dan buka Ubuntu lagi.

**VirtualBox:** pasang Ubuntu Server 26.04. Ubuntu 24.04 tidak bisa dipakai langsung karena PHP bawaannya 8.3.

## 2. Bila server sudah pernah dipasang
Cadangkan dulu: `sudo mysqldump --single-transaction fasilkita | gzip > ~/sebelum-setup.sql.gz` dan `sudo cp /var/www/fasilkita/.env ~/env-lama`.
Skrip tidak menimpa data yang ada, tetapi menulis ulang konfigurasi Nginx, cron, dan nilai produksi di `.env`.

## 3. Ambil kode dan jalankan
```
sudo apt update && sudo apt install -y git
sudo git clone https://github.com/ZulFath1/FasilKita.git /var/www/fasilkita
sudo bash /var/www/fasilkita/deploy/setup-ubuntu.sh
```
Buka `http://localhost`.

## 4. Sebelum dibuka ke publik
```
sudo bash /var/www/fasilkita/deploy/ganti-sandi-demo.sh
bash /var/www/fasilkita/deploy/tunnel.sh
```
Alamat `https://....trycloudflare.com` muncul di terminal dan berubah setiap dijalankan ulang.

## 5. Ambil data untuk laporan
`sudo bash /var/www/fasilkita/deploy/cek-server.sh`

## 6. Memperbarui kode
```
cd /var/www/fasilkita && sudo git pull
sudo bash deploy/setup-ubuntu.sh
```

## 7. Memulihkan backup
Perintah ini mengganti data yang ada sekarang.
```
gunzip -c /var/backups/fasilkita/<nama_berkas>.sql.gz | sudo mysql fasilkita
```
