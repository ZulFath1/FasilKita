#!/usr/bin/env bash
# Membuka FasilKita ke internet lewat Cloudflare quick tunnel (alamat sementara).
# Biarkan jendela ini terbuka selama demo. Tekan Ctrl+C untuk berhenti.
set -euo pipefail
if ! command -v cloudflared >/dev/null; then
    ARSITEKTUR=$(dpkg --print-architecture)
    BERKAS=$(mktemp --suffix=.deb)
    curl -fL -o "$BERKAS" "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-$ARSITEKTUR.deb"
    sudo dpkg -i "$BERKAS"
    rm -f "$BERKAS"
fi
exec cloudflared tunnel --url http://127.0.0.1:80
