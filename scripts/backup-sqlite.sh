#!/usr/bin/env bash
set -e

# Skrip Backup Konsisten SQLite (Mendukung Mode WAL tanpa menghentikan aplikasi)
DB_FILE="${DB_DATABASE:-$(pwd)/database/database.sqlite}"
BACKUP_DIR="${BACKUP_DIR:-$(dirname "$DB_FILE")/backups}"
TIMESTAMP="$(date +"%Y%m%d_%H%M%S")"
BACKUP_FILE="${BACKUP_DIR}/sipak_backup_${TIMESTAMP}.sqlite"

mkdir -p "$BACKUP_DIR"

if command -v sqlite3 >/dev/null 2>&1; then
    sqlite3 "$DB_FILE" ".backup '${BACKUP_FILE}'"
else
    php -r "\$src = new SQLite3('$DB_FILE'); \$dst = new SQLite3('$BACKUP_FILE'); \$src->backup(\$dst);"
fi

echo "Backup SQLite berhasil disimpan secara konsisten ke: ${BACKUP_FILE}"

