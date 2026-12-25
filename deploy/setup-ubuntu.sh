#!/usr/bin/env bash
# Memasang FasilKita di Ubuntu 26.04 LTS (WSL 2 atau VM).
# Jalankan: sudo bash /var/www/fasilkita/deploy/setup-ubuntu.sh
# Aman dijalankan ulang: basis data yang sudah berisi tidak ditimpa.
set -Eeuo pipefail
trap 'echo "GAGAL di baris $LINENO. Baca pesan di atasnya, perbaiki, lalu jalankan ulang." >&2' ERR

APP=/var/www/fasilkita
DB=fasilkita
DB_USER=fasilkita
langkah() { printf '\n== %s\n' "$*"; }
batal() { echo "BATAL: $*" >&2; exit 1; }

# ---------- Pemeriksaan awal ----------
[ "$(id -u)" -eq 0 ] || batal "jalankan dengan sudo."
[ "$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)" = "$APP" ] || batal "kode harus berada di $APP. Lihat PANDUAN_DEPLOY.md."
[ -f "$APP/artisan" ] || batal "$APP/artisan tidak ditemukan."
[ -d /run/systemd/system ] || batal "systemd belum aktif. Lihat PANDUAN_DEPLOY.md bagian 1."

langkah "Memperbarui daftar paket"
export DEBIAN_FRONTEND=noninteractive
apt-get update
PHP_REPO=$(apt-cache policy php-fpm | sed -nE 's/.*(Candidate|Kandidat): *([0-9]+:)?([0-9]+\.[0-9]+).*/\3/p')
[ -n "$PHP_REPO" ] || PHP_REPO=0
dpkg --compare-versions "$PHP_REPO" ge 8.4 || batal "repositori menyediakan PHP $PHP_REPO, sedangkan FasilKita memerlukan minimal 8.4.1. Gunakan Ubuntu 26.04."

langkah "Memasang Nginx, PHP, MySQL, Composer, UFW, dan cron"
apt-get install -y nginx mysql-server composer git unzip curl openssl ufw cron \
    php-fpm php-cli php-mysql php-mbstring php-xml php-curl php-zip php-gd php-bcmath
PHPV=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
systemctl enable --now nginx mysql "php$PHPV-fpm" cron

# ---------- Aplikasi ----------
cd "$APP"
atur() { # atur KUNCI NILAI -> menulis ke .env
    local k=$1 v=$2
    if grep -qE "^#? ?$k=" .env; then sed -i -E "s|^#? ?$k=.*|$k=$v|" .env; else echo "$k=$v" >> .env; fi
}
langkah "Menyiapkan .env"
[ -f .env ] || cp .env.example .env
chown root:www-data .env; chmod 640 .env
DB_PASS=""
if grep -q '^DB_CONNECTION=mysql' .env && grep -q "^DB_USERNAME=$DB_USER\$" .env; then
    DB_PASS=$(sed -n 's/^DB_PASSWORD=//p' .env | tr -d "\"'")
fi
# Kata sandi lama dipakai lagi bila hanya berisi huruf dan angka; selain itu dibuat baru.
[[ "$DB_PASS" =~ ^[A-Za-z0-9]{12,}$ ]] || DB_PASS=$(openssl rand -hex 16)
atur APP_NAME FasilKita
atur APP_ENV production
atur APP_DEBUG false
atur LOG_LEVEL warning
atur APP_URL "${APP_URL:-http://localhost}"
atur DB_CONNECTION mysql
atur DB_HOST 127.0.0.1
atur DB_PORT 3306
atur DB_DATABASE "$DB"
atur DB_USERNAME "$DB_USER"
atur DB_PASSWORD "$DB_PASS"

langkah "Menyiapkan basis data"
for h in localhost 127.0.0.1; do
    mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'$h' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'$h' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$DB_USER'@'$h';
SQL
done

langkah "Memasang pustaka PHP"
rm -f bootstrap/cache/*.php
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

langkah "Migrasi dan data awal"
php artisan config:clear
grep -qE '^APP_KEY=.+' .env || php artisan key:generate --force
php artisan migrate --force
if [ "$(mysql -N -e "SELECT COUNT(*) FROM \`$DB\`.users")" = 0 ]; then
    php artisan db:seed --force
    BARU=1
else
    BARU=0
    echo "Basis data sudah berisi, data awal dilewati."
fi
[ -e public/storage ] || php artisan storage:link
php artisan config:cache
php artisan view:cache

chown -R root:www-data "$APP"
chown -R www-data:www-data storage bootstrap/cache
chmod -R u=rwX,g=rwX,o= storage bootstrap/cache
# Nginx (www-data) perlu membaca kode; skrip deploy hanya boleh diubah root.
git config core.fileMode false 2>/dev/null || true
chmod 755 deploy/*.sh

# ---------- Web server ----------
langkah "Mengatur PHP-FPM dan Nginx"
cat > "/etc/php/$PHPV/fpm/conf.d/99-fasilkita.ini" <<'INI'
upload_max_filesize = 4M
post_max_size = 5M
INI
cat > /etc/nginx/sites-available/fasilkita <<NGINX
server {
    listen 80 default_server;
    server_name _;
    root $APP/public;
    index index.php;
    client_max_body_size 5M;
    server_tokens off;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }
    location ~ \\.php\$ {
        try_files \$uri =404;
        fastcgi_pass unix:/run/php/php$PHPV-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
    }
    location ~ /\\.(?!well-known) {
        deny all;
    }
}
NGINX
ln -sfn /etc/nginx/sites-available/fasilkita /etc/nginx/sites-enabled/fasilkita
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl restart "php$PHPV-fpm"
systemctl reload nginx

# ---------- Cron dan firewall ----------
langkah "Mengatur cron"
install -d -m 700 /var/backups/fasilkita
touch /var/log/fasilkita-cron.log && chown www-data:www-data /var/log/fasilkita-cron.log
cat > /etc/cron.d/fasilkita <<CRON
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
0 2 * * * root $APP/deploy/backup-db.sh >> /var/log/fasilkita-backup.log 2>&1
0 * * * * www-data cd $APP && php artisan fasilkita:cek-langganan >> /var/log/fasilkita-cron.log 2>&1
CRON
chmod 644 /etc/cron.d/fasilkita

langkah "Mengatur firewall"
ufw allow 'Nginx Full'
# SSH hanya dibuka bila memang dipakai, supaya akses jarak jauh tidak terputus.
if systemctl is-active --quiet ssh || systemctl is-active --quiet ssh.socket; then ufw allow OpenSSH; fi
ufw --force enable

langkah "Memeriksa hasil"
"$APP/deploy/backup-db.sh"
KODE=$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1/login || true)
[ "$KODE" = 200 ] || batal "halaman login membalas kode $KODE. Periksa $APP/storage/logs dan /var/log/nginx/error.log."
echo "SELESAI. Buka http://localhost di peramban."
echo "Untuk alamat publik: bash $APP/deploy/tunnel.sh"
if [ "$BARU" = 1 ]; then
    echo "PENTING: akun demo masih memakai kata sandi bawaan. Ganti sebelum alamat dibagikan:"
    echo "  sudo bash $APP/deploy/ganti-sandi-demo.sh"
fi
