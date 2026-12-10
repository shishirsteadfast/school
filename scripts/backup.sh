#!/usr/bin/env bash
set -euo pipefail

# CLI MySQL + Storage Backup Script for SMS (SRS §21.3 / RC-06)
# Usage: ./scripts/backup.sh [backup_dir]

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${PROJECT_ROOT}/.env"

if [[ ! -f "${ENV_FILE}" ]]; then
    echo "Error: .env file not found at ${ENV_FILE}" >&2
    exit 1
fi

read_env() {
    local key="$1"
    grep -E "^${key}=" "${ENV_FILE}" | tail -n 1 | cut -d '=' -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//"
}

DB_HOST="${DB_HOST:-$(read_env DB_HOST)}"
DB_PORT="${DB_PORT:-$(read_env DB_PORT)}"
DB_DATABASE="${DB_DATABASE:-$(read_env DB_DATABASE)}"
DB_USERNAME="${DB_USERNAME:-$(read_env DB_USERNAME)}"
DB_PASSWORD="${DB_PASSWORD:-$(read_env DB_PASSWORD)}"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"

BACKUP_ROOT="${1:-${PROJECT_ROOT}/storage/backups}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
TARGET_DIR="${BACKUP_ROOT}/${TIMESTAMP}"
mkdir -p "${TARGET_DIR}"

DB_DUMP_FILE="${TARGET_DIR}/${DB_DATABASE}_${TIMESTAMP}.sql.gz"
STORAGE_ARCHIVE="${TARGET_DIR}/storage_app_${TIMESTAMP}.tar.gz"

export MYSQL_PWD="${DB_PASSWORD}"
mysqldump \
    --host="${DB_HOST}" \
    --port="${DB_PORT}" \
    --user="${DB_USERNAME}" \
    --single-transaction \
    --routines \
    --triggers \
    --no-tablespaces \
    --default-character-set=utf8mb4 \
    "${DB_DATABASE}" | gzip -9 > "${DB_DUMP_FILE}"
unset MYSQL_PWD

if [[ -d "${PROJECT_ROOT}/storage/app" ]]; then
    tar -czf "${STORAGE_ARCHIVE}" -C "${PROJECT_ROOT}/storage" app
fi

(cd "${TARGET_DIR}" && find . -maxdepth 1 -type f ! -name SHA256SUMS -exec sha256sum {} + > SHA256SUMS)

echo "Backup completed cleanly in: ${TARGET_DIR}"
ls -lh "${TARGET_DIR}"
