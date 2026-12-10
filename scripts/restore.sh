#!/usr/bin/env bash
set -euo pipefail

# CLI MySQL + Storage Restore Script for SMS (SRS §21.3 / RC-06)
# Usage: ./scripts/restore.sh <path_to_sql_or_sql_gz> [--yes] [storage_tar_gz]

if [[ $# -lt 1 ]]; then
    echo "Usage: $0 <path_to_sql_or_sql_gz> [--yes] [optional_storage_tar_gz]" >&2
    exit 1
fi

DUMP_FILE="$1"
shift

AUTO_CONFIRM=false
STORAGE_ARCHIVE=""
for arg in "$@"; do
    if [[ "${arg}" == "--yes" ]]; then
        AUTO_CONFIRM=true
    elif [[ -f "${arg}" ]]; then
        STORAGE_ARCHIVE="${arg}"
    fi
done

if [[ ! -f "${DUMP_FILE}" ]]; then
    echo "Error: Dump file not found: ${DUMP_FILE}" >&2
    exit 1
fi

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

if [[ "${AUTO_CONFIRM}" != "true" ]]; then
    read -r -p "This will overwrite database '${DB_DATABASE}' at ${DB_HOST}:${DB_PORT}. Type 'RESTORE' to continue: " REPLY
    if [[ "${REPLY}" != "RESTORE" ]]; then
        echo "Aborted."
        exit 1
    fi
fi

export MYSQL_PWD="${DB_PASSWORD}"
if [[ "${DUMP_FILE}" == *.gz ]]; then
    gzip -dc "${DUMP_FILE}" | mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USERNAME}" --default-character-set=utf8mb4 "${DB_DATABASE}"
else
    mysql --host="${DB_HOST}" --port="${DB_PORT}" --user="${DB_USERNAME}" --default-character-set=utf8mb4 "${DB_DATABASE}" < "${DUMP_FILE}"
fi
unset MYSQL_PWD

if [[ -n "${STORAGE_ARCHIVE}" ]]; then
    tar -xzf "${STORAGE_ARCHIVE}" -C "${PROJECT_ROOT}/storage"
fi

echo "Database restore to '${DB_DATABASE}' completed successfully."
