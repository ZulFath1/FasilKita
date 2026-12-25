#!/usr/bin/env bash
# Mengganti kata sandi SEMUA akun di basis data dengan satu kata sandi baru.
# Hanya untuk data demo, jangan dipakai bila sudah ada pengguna sungguhan.
set -euo pipefail
cd /var/www/fasilkita
read -rsp "Kata sandi baru (minimal 10 karakter): " SANDI; echo
[ "${#SANDI}" -ge 10 ] || { echo "Terlalu pendek."; exit 1; }
read -rp "Ganti kata sandi SEMUA akun? Ketik YA: " JAWAB
[ "$JAWAB" = YA ] || { echo "Dibatalkan."; exit 1; }
HASH=$(printf '%s' "$SANDI" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_BCRYPT, ["cost" => 12]);')
mysql fasilkita -e "UPDATE users SET password='$HASH', remember_token=NULL; DELETE FROM sessions;"
echo "Selesai. Semua akun kini memakai kata sandi baru."
