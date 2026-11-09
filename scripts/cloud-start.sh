#!/usr/bin/env bash
set -e

echo "==> [SIPAK Cloud] Menyiapkan lingkungan produksi PaaS..."

# 1. Tentukan lokasi SQLite pada Persistent Volume (default ke database/database.sqlite bila belum diset)
DB_FILE="${DB_DATABASE:-$(pwd)/database/database.sqlite}"
DB_DIR="$(dirname "$DB_FILE")"

# 2. Pastikan direktori database dan direktori unggahan pada Persistent Volume ada dan dapat ditulis
mkdir -p "$DB_DIR"
mkdir -p "$DB_DIR/backups"
mkdir -p "$DB_DIR/public_uploads/equipment"

if [ ! -f "$DB_FILE" ]; then
    echo "==> [SIPAK Cloud] Membuat file SQLite baru pada penyimpanan persisten: $DB_FILE"
    touch "$DB_FILE"
fi

chmod -R ug+rwX "$DB_DIR" storage bootstrap/cache || true

# 3. Jika menggunakan Persistent Volume (/data), arahkan storage/app/public/equipment ke volume persisten
if [ "$DB_DIR" != "$(pwd)/database" ]; then
    rm -rf storage/app/public/equipment
    ln -sfn "$DB_DIR/public_uploads/equipment" storage/app/public/equipment
fi

# 4. Hubungkan symlink public/storage dan jalankan migrasi database secara aman (tanpa menghapus data)
php artisan storage:link --force || true
php artisan migrate --force

# 5. Optimasi cache konfigurasi dan tampilan untuk produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Jalankan server aplikasi dengan document root ke folder public
PORT="${PORT:-8080}"
echo "==> [SIPAK Cloud] Menjalankan server pada port ${PORT} (Document Root: public/)..."
exec php -S "0.0.0.0:${PORT}" -t public

