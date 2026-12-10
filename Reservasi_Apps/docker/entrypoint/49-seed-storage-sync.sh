#!/bin/sh
# 49-seed-storage-sync.sh — D'RESTO.
#
# Latar: volume `app-storage` di-mount ke /var/www/html/storage/app. Jika volume
# tersebut sudah ada (mis. dibuat saat deploy pertama dalam keadaan kosong),
# foto seed bawaan image TIDAK terlihat karena tertutup volume.
#
# Solusi: Dockerfile membake salinan foto seed ke /seed-storage (tidak
# di-mount volume apa pun, isinya selalu sama dengan image). Script ini
# menyalin file yang HILANG saja ke disk public Laravel. TIDAK PERNAH
# menimpa atau menghapus -> upload/editan admin aman. Idempoten.
#
# Dijalankan otomatis oleh entrypoint serversideup: semua *.sh di
# /etc/entrypoint.d dieksekusi urut `sort -V`, jadi 49 berjalan SEBELUM
# 50-laravel-automations.sh (storage:link + migrate). Berjalan sebagai root.
set -eu

SRC="${SEED_STORAGE_SRC:-/seed-storage}"
DEST="${SEED_STORAGE_DEST:-/var/www/html/storage/app/public}"
OWNER="${SEED_STORAGE_OWNER:-www-data}"

if [ ! -d "$SRC" ]; then
    echo "[seed-sync] SKIP: sumber $SRC tidak ada di image ini."
    exit 0
fi

mkdir -p "$DEST"

LIST="$(mktemp)"
find "$SRC" -type f -print | sort > "$LIST"

copied=0
skipped=0
while IFS= read -r src_file; do
    rel="${src_file#$SRC/}"
    dest_file="$DEST/$rel"
    if [ -e "$dest_file" ]; then
        skipped=$((skipped + 1))
    else
        mkdir -p "$(dirname "$dest_file")"
        cp -p "$src_file" "$dest_file"
        copied=$((copied + 1))
    fi
done < "$LIST"
rm -f "$LIST"

chown -R "$OWNER:$OWNER" "$DEST"

echo "[seed-sync] selesai: $copied file disalin, $skipped file sudah ada (dilewati)."
