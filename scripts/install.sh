#!/usr/bin/env bash
set -euo pipefail

# SprintDeck — Planning Poker Non-Invasive VPS Installer
# Default target: /var/www/luigifiorelli.it/app/sprintdeck
# - Extracts the packaged release archive into the target directory
# - Creates backend/config/config.json ONLY if missing (never overwrites existing config)
# - Auto-generates a strong Admin password (Argon2id hash) on first install
# - Runs idempotent DB migrations (if DB is already configured and reachable)
# - NEVER modifies shared system files (/etc/nginx/*, /etc/systemd/*, /etc/php/*, /etc/cron*)

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TARGET_DIR="/var/www/luigifiorelli.it/app/sprintdeck"
BASE_PATH="/app/sprintdeck"
PUBLIC_BASE_URL="https://luigifiorelli.it/app/sprintdeck"
CORS_ORIGIN="https://luigifiorelli.it"
WEB_USER="${WEB_USER:-www-data}"
SKIP_RELOAD=0

while [[ $# -gt 0 ]]; do
  case "$1" in
    --target)
      TARGET_DIR="$2"
      shift 2
      ;;
    --base-path)
      BASE_PATH="$2"
      shift 2
      ;;
    --skip-reload)
      SKIP_RELOAD=1
      shift
      ;;
    -h|--help)
      echo "Usage: sudo bash install.sh [--target /var/www/luigifiorelli.it/app/sprintdeck] [--base-path /app/sprintdeck] [--skip-reload]"
      exit 0
      ;;
    *)
      echo "Unknown option: $1" >&2
      exit 2
      ;;
  esac
done

command -v php >/dev/null 2>&1 || { echo "Error: php CLI is required." >&2; exit 1; }
command -v tar >/dev/null 2>&1 || { echo "Error: tar is required." >&2; exit 1; }

ARCHIVE="$(ls -1t "${SCRIPT_DIR}"/sprintdeck-*.tar.gz 2>/dev/null | head -n 1 || true)"
if [[ -z "${ARCHIVE}" || ! -f "${ARCHIVE}" ]]; then
  echo "Error: No sprintdeck-*.tar.gz archive found in ${SCRIPT_DIR}." >&2
  exit 1
fi

echo "==> Installing $(basename "${ARCHIVE}") into ${TARGET_DIR}"

mkdir -p "${TARGET_DIR}"

# Preserve existing config.json if present
CONFIG_FILE="${TARGET_DIR}/backend/config/config.json"
PRESERVED_CONFIG=""
if [[ -f "${CONFIG_FILE}" ]]; then
  PRESERVED_CONFIG="$(mktemp)"
  cp -p "${CONFIG_FILE}" "${PRESERVED_CONFIG}"
  echo "==> Existing config.json detected: it will be preserved untouched."
fi

# Backup previous release (excluding .releases-backup and config.json)
if [[ -d "${TARGET_DIR}/backend" || -d "${TARGET_DIR}/frontend" ]]; then
  BACKUP_DIR="${TARGET_DIR}/.releases-backup"
  mkdir -p "${BACKUP_DIR}"
  BACKUP_NAME="backup-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
  tar -czf "${BACKUP_DIR}/${BACKUP_NAME}" \
    --exclude=".releases-backup" \
    --exclude="backend/config/config.json" \
    -C "${TARGET_DIR}" . 2>/dev/null || true
  echo "==> Previous release backed up to ${BACKUP_DIR}/${BACKUP_NAME}"
fi

# Extract new release
tar -xzf "${ARCHIVE}" -C "${TARGET_DIR}"

# Restore existing config OR initialize from template with production defaults & auto-generated Admin password
if [[ -n "${PRESERVED_CONFIG}" && -f "${PRESERVED_CONFIG}" ]]; then
  mv -f "${PRESERVED_CONFIG}" "${CONFIG_FILE}"
  chmod 0640 "${CONFIG_FILE}" || true
  echo "==> Existing backend/config/config.json preserved."
elif [[ ! -f "${CONFIG_FILE}" ]]; then
  TEMPLATE_FILE="${TARGET_DIR}/backend/config/config.template.json"
  if [[ ! -f "${TEMPLATE_FILE}" ]]; then
    echo "Error: Missing ${TEMPLATE_FILE}" >&2
    exit 1
  fi
  cp "${TEMPLATE_FILE}" "${CONFIG_FILE}"
  chmod 0640 "${CONFIG_FILE}" || true

  GENERATED_PASS="$(php -r '
    $cfgPath = $argv[1];
    $basePath = $argv[2];
    $baseUrl = $argv[3];
    $corsOrigin = $argv[4];
    $pass = bin2hex(random_bytes(16));
    $hash = password_hash($pass, PASSWORD_ARGON2ID, ["memory_cost" => 65536, "time_cost" => 4, "threads" => 1]);
    $data = json_decode(file_get_contents($cfgPath), true, 16, JSON_THROW_ON_ERROR);
    $data["app"]["env"] = "production";
    $data["app"]["base_path"] = $basePath;
    $data["app"]["base_url"] = $baseUrl;
    $data["security"]["cors_allowed_origins"] = [$corsOrigin];
    $data["security"]["cookie_secure"] = true;
    $data["admin"]["password_hash"] = $hash;
    file_put_contents($cfgPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    echo $pass;
  ' "${CONFIG_FILE}" "${BASE_PATH}" "${PUBLIC_BASE_URL}" "${CORS_ORIGIN}")"

  echo "========================================================================"
  echo " FIRST-TIME INSTALLATION: backend/config/config.json created from template"
  echo " Generated Admin Password (shown ONCE — save it securely now):"
  echo "   Username: admin"
  echo "   Password: ${GENERATED_PASS}"
  echo " Next: edit ${CONFIG_FILE} with your MariaDB and SMTP settings,"
  echo " then run: php ${TARGET_DIR}/backend/bin/migrate.php up"
  echo "========================================================================"
fi

mkdir -p "${TARGET_DIR}/backend/logs"
chmod 0750 "${TARGET_DIR}/backend/logs" || true

if [[ ${EUID} -eq 0 ]] && id "${WEB_USER}" >/dev/null 2>&1; then
  chown -R "${WEB_USER}:${WEB_USER}" "${TARGET_DIR}/backend/logs" 2>/dev/null || true
  chown "root:${WEB_USER}" "${CONFIG_FILE}" 2>/dev/null || chown "${WEB_USER}:${WEB_USER}" "${CONFIG_FILE}" 2>/dev/null || true
fi

# Run idempotent migrations if DB is already reachable
if php "${TARGET_DIR}/backend/bin/migrate.php" up --config "${CONFIG_FILE}" >/dev/null 2>&1; then
  echo "==> Database migrations applied successfully."
else
  echo "==> Skipping automatic DB migration (database not yet configured or unreachable)."
  echo "    After configuring ${CONFIG_FILE}, run: php ${TARGET_DIR}/backend/bin/migrate.php up"
fi

# Non-invasive service reload (never modifies any Nginx/systemd config file)
if [[ "${SKIP_RELOAD}" -eq 0 ]]; then
  if command -v nginx >/dev/null 2>&1 && nginx -t >/dev/null 2>&1; then
    systemctl reload nginx 2>/dev/null || service nginx reload 2>/dev/null || true
    echo "==> Nginx reloaded (configuration left untouched)."
  fi
  if command -v systemctl >/dev/null 2>&1; then
    systemctl reload php8.3-fpm 2>/dev/null || true
  fi
fi

echo "==> Installation finished successfully (version $(tr -d '[:space:]' < "${TARGET_DIR}/VERSION"))."
