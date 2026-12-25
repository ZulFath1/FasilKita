#!/usr/bin/env bash
# Menampilkan data server untuk mengisi bagian [ISI] pada laporan.
# Jalankan: sudo bash /var/www/fasilkita/deploy/cek-server.sh
j() { printf '\n----- %s\n' "$*"; }
PHPV=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
j "Tabel 3.9: CPU (nproc)";              nproc
j "Tabel 3.9: RAM (free -h)";            free -h
j "Tabel 3.9: Penyimpanan (df -h /)";    df -h /
j "Tabel 3.9: Alamat IP (hostname -I)";  hostname -I
j "Versi perangkat lunak";               . /etc/os-release; echo "$PRETTY_NAME"; nginx -v 2>&1; php -v | head -1; mysql --version
j "Gambar 4.14: status layanan";         systemctl status nginx "php$PHPV-fpm" mysql --no-pager -n 0
j "Gambar 4.14: firewall";               ufw status
j "TC-15: migrate:status";               cd /var/www/fasilkita && sudo -u www-data php artisan migrate:status
j "TC-05: jumlah data (bandingkan sebelum dan sesudah restart)"
mysql -t fasilkita -e "SELECT (SELECT COUNT(*) FROM users) akun, (SELECT COUNT(*) FROM ruangan) ruangan, (SELECT COUNT(*) FROM alat) alat, (SELECT COUNT(*) FROM peminjaman) peminjaman"
j "TC-17: port yang mendengarkan";       ss -tln
j "Gambar 4.16: backup dan cron";        ls -lh /var/backups/fasilkita; cat /etc/cron.d/fasilkita
