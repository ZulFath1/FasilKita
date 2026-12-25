#!/usr/bin/env bash
# Mencadangkan basis data FasilKita dan menghapus cadangan lebih dari 7 hari.
set -euo pipefail
umask 077
DIR=/var/backups/fasilkita
mkdir -p "$DIR"
FILE="$DIR/fasilkita_$(date +%Y%m%d_%H%M%S).sql.gz"
trap 'rm -f "$FILE.tmp"' EXIT
mysqldump --single-transaction --routines fasilkita | gzip > "$FILE.tmp"
gzip -t "$FILE.tmp"
mv "$FILE.tmp" "$FILE"
find "$DIR" -name 'fasilkita_*.sql.gz' -mtime +7 -delete
echo "[$(date '+%F %T')] Backup selesai: $FILE"
