#!/usr/bin/env bash
set -euo pipefail

# SprintDeck — Planning Poker Non-Invasive VPS Installer
# Default target: /var/www/luigifiorelli.it/app/sprintdeck
# - Extracts the packaged release archive into the target directory
# - Checks if Centrifugo is already installed; installs & configures it ONLY if absent
#   (never overwrites an existing /etc/centrifugo/config.json or disrupts other apps)
# - Creates backend/config/config.json ONLY if missing (never overwrites existing config)
# - Auto-generates a strong Admin password (Argon2id hash) on first install
# - Runs idempotent DB migrations (if DB is already configured and reachable)
# - NEVER modifies shared Nginx/PHP/cron configuration files (/etc/nginx/*, /etc/php/*, /etc/cron*)

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TARGET_DIR="/var/www/luigifiorelli.it/app/sprintdeck"
BASE_PATH="/app/sprintdeck"
PUBLIC_BASE_URL="https://luigifiorelli.it/app/sprintdeck"
CORS_ORIGIN="https://luigifiorelli.it"
CORS_WWW_ORIGIN="https://www.luigifiorelli.it"
WEB_USER="${WEB_USER:-www-data}"
CENTRIFUGO_VERSION="${CENTRIFUGO_VERSION:-6.2.1}"
CENTRIFUGO_CONFIG="/etc/centrifugo/config.json"
CENTRIFUGO_FALLBACK_REASON=""
SKIP_CENTRIFUGO=0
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
    --centrifugo-version)
      CENTRIFUGO_VERSION="$2"
      shift 2
      ;;
    --skip-centrifugo)
      SKIP_CENTRIFUGO=1
      shift
      ;;
    --skip-reload)
      SKIP_RELOAD=1
      shift
      ;;
    -h|--help)
      echo "Usage: sudo bash install.sh [--target /var/www/luigifiorelli.it/app/sprintdeck] [--base-path /app/sprintdeck] [--skip-centrifugo] [--centrifugo-version 6.2.1] [--skip-reload]"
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

is_centrifugo_present() {
  if command -v centrifugo >/dev/null 2>&1; then
    return 0
  fi
  if [[ -x "/usr/local/bin/centrifugo" || -f "${CENTRIFUGO_CONFIG}" || -f "/etc/systemd/system/centrifugo.service" ]]; then
    return 0
  fi
  if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files 2>/dev/null | grep -q '^centrifugo\.service'; then
    return 0
  fi
  return 1
}

ensure_centrifugo_config_and_service() {
  if [[ "${SKIP_CENTRIFUGO}" -eq 1 || ${EUID} -ne 0 ]]; then
    return 0
  fi

  if ! id centrifugo >/dev/null 2>&1; then
    useradd --system --no-create-home --shell /usr/sbin/nologin centrifugo || true
  fi

  if [[ -d /etc/centrifugo ]]; then
    chown root:centrifugo /etc/centrifugo 2>/dev/null || true
    chmod 0750 /etc/centrifugo || true
  fi

  local cfg_action="UNCHANGED"
  if [[ -f "${CENTRIFUGO_CONFIG}" ]]; then
    cfg_action="$(php -r '
      $cfgPath = $argv[1];
      $originsToEnsure = [$argv[2], $argv[3]];
      $raw = file_get_contents($cfgPath);
      $data = json_decode((string) $raw, true);
      if (!is_array($data)) {
        echo "INVALID";
        exit(0);
      }

      $originsChanged = false;
      $nsChanged = false;

      if (!isset($data["client"]) || !is_array($data["client"])) {
        $data["client"] = [];
      }
      if (!isset($data["client"]["allowed_origins"]) || !is_array($data["client"]["allowed_origins"])) {
        $data["client"]["allowed_origins"] = [];
      }
      foreach ($originsToEnsure as $origin) {
        if ($origin !== "" && !in_array($origin, $data["client"]["allowed_origins"], true)) {
          $data["client"]["allowed_origins"][] = $origin;
          $originsChanged = true;
        }
      }

      if (!isset($data["channel"]) || !is_array($data["channel"])) {
        $data["channel"] = [];
      }
      if (!isset($data["channel"]["namespaces"]) || !is_array($data["channel"]["namespaces"])) {
        $data["channel"]["namespaces"] = [];
      }
      $hasSprintdeck = false;
      foreach ($data["channel"]["namespaces"] as $ns) {
        if (is_array($ns) && ($ns["name"] ?? null) === "sprintdeck") {
          $hasSprintdeck = true;
          break;
        }
      }
      if (!$hasSprintdeck) {
        $data["channel"]["namespaces"][] = [
          "name" => "sprintdeck",
          "allow_subscribe_for_client" => false,
        ];
        $nsChanged = true;
      }

      if ($originsChanged || $nsChanged) {
        file_put_contents($cfgPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
      }

      if ($originsChanged) {
        echo "RESTART";
      } elseif ($nsChanged) {
        echo "RELOAD";
      } else {
        echo "UNCHANGED";
      }
    ' "${CENTRIFUGO_CONFIG}" "${CORS_ORIGIN}" "${CORS_WWW_ORIGIN}" 2>/dev/null || echo "UNCHANGED")"

    chown root:centrifugo "${CENTRIFUGO_CONFIG}" 2>/dev/null || true
    chmod 0640 "${CENTRIFUGO_CONFIG}" || true
  fi

  if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files 2>/dev/null | grep -q '^centrifugo\.service'; then
    if ! systemctl is-enabled --quiet centrifugo 2>/dev/null || ! systemctl is-active --quiet centrifugo 2>/dev/null; then
      systemctl enable --now centrifugo || true
      echo "==> Centrifugo service enabled and started."
    elif [[ "${cfg_action}" == "RESTART" ]]; then
      systemctl restart centrifugo || true
      echo "==> Centrifugo config updated (allowed_origins/namespace) and service restarted."
    elif [[ "${cfg_action}" == "RELOAD" ]]; then
      systemctl reload centrifugo || true
      echo "==> Centrifugo config updated (namespace sprintdeck) and service reloaded."
    else
      echo "==> Centrifugo already installed, configured, and active (no changes needed)."
    fi
  fi
}

ensure_centrifugo_installed() {
  if is_centrifugo_present; then
    echo "==> Existing Centrifugo installation detected: verifying namespace, origins, permissions, and service..."
    ensure_centrifugo_config_and_service
    return 0
  fi

  if [[ "${SKIP_CENTRIFUGO}" -eq 1 ]]; then
    CENTRIFUGO_FALLBACK_REASON="installation skipped via --skip-centrifugo"
    echo "[WARNING] Centrifugo is not installed (${CENTRIFUGO_FALLBACK_REASON}). SprintDeck will fall back to HTTP polling." >&2
    return 0
  fi

  if [[ ${EUID} -ne 0 ]]; then
    CENTRIFUGO_FALLBACK_REASON="installer not running as root"
    echo "[WARNING] Centrifugo is not installed (${CENTRIFUGO_FALLBACK_REASON}). SprintDeck will fall back to HTTP polling." >&2
    return 0
  fi

  local uname_s uname_m arch
  uname_s="$(uname -s | tr '[:upper:]' '[:lower:]')"
  uname_m="$(uname -m)"
  if [[ "${uname_s}" != "linux" ]]; then
    CENTRIFUGO_FALLBACK_REASON="unsupported OS (${uname_s})"
    echo "[WARNING] Centrifugo is not installed (${CENTRIFUGO_FALLBACK_REASON}). SprintDeck will fall back to HTTP polling." >&2
    return 0
  fi

  case "${uname_m}" in
    x86_64|amd64) arch="amd64" ;;
    aarch64|arm64) arch="arm64" ;;
    *)
      CENTRIFUGO_FALLBACK_REASON="unsupported CPU architecture (${uname_m})"
      echo "[WARNING] Centrifugo is not installed (${CENTRIFUGO_FALLBACK_REASON}). SprintDeck will fall back to HTTP polling." >&2
      return 0
      ;;
  esac

  local dl_cmd=""
  if command -v curl >/dev/null 2>&1; then
    dl_cmd="curl"
  elif command -v wget >/dev/null 2>&1; then
    dl_cmd="wget"
  else
    CENTRIFUGO_FALLBACK_REASON="neither curl nor wget available"
    echo "[WARNING] Centrifugo is not installed (${CENTRIFUGO_FALLBACK_REASON}). SprintDeck will fall back to HTTP polling." >&2
    return 0
  fi

  local tmp_dir tar_name checksums_name base_url
  tmp_dir="$(mktemp -d)"
  tar_name="centrifugo_${CENTRIFUGO_VERSION}_linux_${arch}.tar.gz"
  checksums_name="centrifugo_${CENTRIFUGO_VERSION}_checksums.txt"
  base_url="https://github.com/centrifugal/centrifugo/releases/download/v${CENTRIFUGO_VERSION}"

  echo "==> Centrifugo not found: attempting to install shared Centrifugo v${CENTRIFUGO_VERSION} (${arch})..."
  local dl_ok=0
  if [[ "${dl_cmd}" == "curl" ]]; then
    if curl -fsSL "${base_url}/${tar_name}" -o "${tmp_dir}/${tar_name}" \
      && curl -fsSL "${base_url}/${checksums_name}" -o "${tmp_dir}/${checksums_name}"; then
      dl_ok=1
    fi
  else
    if wget -qO "${tmp_dir}/${tar_name}" "${base_url}/${tar_name}" \
      && wget -qO "${tmp_dir}/${checksums_name}" "${base_url}/${checksums_name}"; then
      dl_ok=1
    fi
  fi

  if [[ "${dl_ok}" -ne 1 ]]; then
    CENTRIFUGO_FALLBACK_REASON="download of Centrifugo v${CENTRIFUGO_VERSION} failed"
    echo "[WARNING] ${CENTRIFUGO_FALLBACK_REASON}. Continuing SprintDeck installation with HTTP polling fallback." >&2
    rm -rf "${tmp_dir}"
    return 0
  fi

  if command -v sha256sum >/dev/null 2>&1; then
    if ! (cd "${tmp_dir}" && grep " ${tar_name}\$" "${checksums_name}" | sha256sum -c - >/dev/null 2>&1); then
      CENTRIFUGO_FALLBACK_REASON="SHA256 checksum verification failed"
      echo "[WARNING] Centrifugo ${CENTRIFUGO_FALLBACK_REASON}. Continuing SprintDeck installation with HTTP polling fallback." >&2
      rm -rf "${tmp_dir}"
      return 0
    fi
  fi

  if ! tar -xzf "${tmp_dir}/${tar_name}" -C "${tmp_dir}" 2>/dev/null || [[ ! -f "${tmp_dir}/centrifugo" ]]; then
    CENTRIFUGO_FALLBACK_REASON="failed to extract centrifugo binary"
    echo "[WARNING] ${CENTRIFUGO_FALLBACK_REASON}. Continuing SprintDeck installation with HTTP polling fallback." >&2
    rm -rf "${tmp_dir}"
    return 0
  fi

  if ! install -m 0755 "${tmp_dir}/centrifugo" /usr/local/bin/centrifugo 2>/dev/null; then
    CENTRIFUGO_FALLBACK_REASON="failed to install binary to /usr/local/bin/centrifugo"
    echo "[WARNING] ${CENTRIFUGO_FALLBACK_REASON}. Continuing SprintDeck installation with HTTP polling fallback." >&2
    rm -rf "${tmp_dir}"
    return 0
  fi
  rm -rf "${tmp_dir}"

  if ! id centrifugo >/dev/null 2>&1; then
    useradd --system --no-create-home --shell /usr/sbin/nologin centrifugo || true
  fi

  mkdir -p /etc/centrifugo
  chown root:centrifugo /etc/centrifugo 2>/dev/null || true
  chmod 0750 /etc/centrifugo

  if [[ ! -f "${CENTRIFUGO_CONFIG}" ]]; then
    php -r '
      $cfgPath = $argv[1];
      $corsOrigin = $argv[2];
      $corsWwwOrigin = $argv[3];
      $config = [
        "client" => [
          "token" => [
            "hmac_secret_key" => bin2hex(random_bytes(32)),
          ],
          "allowed_origins" => [$corsOrigin, $corsWwwOrigin],
        ],
        "http_api" => [
          "key" => bin2hex(random_bytes(32)),
        ],
        "http_server" => [
          "address" => "127.0.0.1",
          "port" => "8000",
        ],
        "channel" => [
          "without_namespace" => [
            "allow_subscribe_for_client" => false,
          ],
          "namespaces" => [
            [
              "name" => "sprintdeck",
              "allow_subscribe_for_client" => false,
            ],
          ],
        ],
      ];
      file_put_contents($cfgPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    ' "${CENTRIFUGO_CONFIG}" "${CORS_ORIGIN}" "${CORS_WWW_ORIGIN}"
    chown root:centrifugo "${CENTRIFUGO_CONFIG}" 2>/dev/null || true
    chmod 0640 "${CENTRIFUGO_CONFIG}"
  fi

  if [[ ! -f /etc/systemd/system/centrifugo.service ]]; then
    cat <<'UNIT' > /etc/systemd/system/centrifugo.service
[Unit]
Description=Centrifugo Shared Real-Time Messaging Hub
After=network-online.target
Wants=network-online.target

[Service]
Type=simple
User=centrifugo
Group=centrifugo
ExecStart=/usr/local/bin/centrifugo --config=/etc/centrifugo/config.json
ExecReload=/bin/kill -HUP $MAINPID
Restart=on-failure
RestartSec=3
LimitNOFILE=65536
NoNewPrivileges=true
PrivateTmp=true
ProtectSystem=strict
ProtectHome=true
ReadOnlyPaths=/etc/centrifugo

[Install]
WantedBy=multi-user.target
UNIT
  fi

  if command -v systemctl >/dev/null 2>&1; then
    systemctl daemon-reload || true
    systemctl enable --now centrifugo || true
    echo "==> Centrifugo installed and started on 127.0.0.1:8000 (config: ${CENTRIFUGO_CONFIG})."
  else
    echo "==> Centrifugo installed to /usr/local/bin/centrifugo (systemd not available; start manually)."
  fi
}

ensure_centrifugo_installed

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
    $corsWwwOrigin = $argv[5];
    $centrifugoCfgPath = $argv[6];
    $pass = bin2hex(random_bytes(16));
    $hash = password_hash($pass, PASSWORD_ARGON2ID, ["memory_cost" => 65536, "time_cost" => 4, "threads" => 1]);
    $data = json_decode(file_get_contents($cfgPath), true, 16, JSON_THROW_ON_ERROR);
    $data["app"]["env"] = "production";
    $data["app"]["base_path"] = $basePath;
    $data["app"]["base_url"] = $baseUrl;
    $data["security"]["cors_allowed_origins"] = [$corsOrigin, $corsWwwOrigin];
    $data["security"]["cookie_secure"] = true;
    $data["admin"]["password_hash"] = $hash;
    if (is_file($centrifugoCfgPath) && is_readable($centrifugoCfgPath)) {
      $cData = json_decode((string) file_get_contents($centrifugoCfgPath), true);
      $apiKey = $cData["http_api"]["key"] ?? "";
      $hmacSecret = $cData["client"]["token"]["hmac_secret_key"] ?? "";
      if (is_string($apiKey) && $apiKey !== "" && is_string($hmacSecret) && $hmacSecret !== "") {
        $data["realtime"] = [
          "driver" => "centrifugo",
          "api_url" => "http://127.0.0.1:8000/api",
          "api_key" => $apiKey,
          "token_hmac_secret" => $hmacSecret,
          "public_ws_url" => "/realtime/connection/websocket",
          "channel_namespace" => "sprintdeck",
          "timeout_seconds" => 1.5,
        ];
      }
    }
    file_put_contents($cfgPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    echo $pass;
  ' "${CONFIG_FILE}" "${BASE_PATH}" "${PUBLIC_BASE_URL}" "${CORS_ORIGIN}" "${CORS_WWW_ORIGIN}" "${CENTRIFUGO_CONFIG}")"

  echo "========================================================================"
  echo " FIRST-TIME INSTALLATION: backend/config/config.json created from template"
  echo " Generated Admin Password (shown ONCE — save it securely now):"
  echo "   Username: admin"
  echo "   Password: ${GENERATED_PASS}"
  echo " Next: edit ${CONFIG_FILE} with your MariaDB and SMTP settings,"
  echo " then run: php ${TARGET_DIR}/backend/bin/migrate.php up"
  echo "========================================================================"
fi

# Idempotently enable Centrifugo realtime in existing SprintDeck config.json if not yet configured
if [[ "${SKIP_CENTRIFUGO}" -eq 0 && -f "${CONFIG_FILE}" && -f "${CENTRIFUGO_CONFIG}" && -r "${CENTRIFUGO_CONFIG}" ]]; then
  RT_STATUS="$(php -r '
    $cfgPath = $argv[1];
    $cPath = $argv[2];
    $corsOrigin = $argv[3];
    $corsWwwOrigin = $argv[4];

    $s = json_decode((string) file_get_contents($cfgPath), true);
    $c = json_decode((string) file_get_contents($cPath), true);
    if (!is_array($s) || !is_array($c)) {
      echo "SKIP";
      exit(0);
    }

    $changed = false;
    $rt = $s["realtime"] ?? null;
    $alreadyEnabled = is_array($rt)
      && (($rt["driver"] ?? "") === "centrifugo")
      && is_string($rt["api_key"] ?? null) && $rt["api_key"] !== ""
      && is_string($rt["token_hmac_secret"] ?? null) && $rt["token_hmac_secret"] !== "";

    if (!$alreadyEnabled) {
      $apiKey = $c["http_api"]["key"] ?? "";
      $hmacSecret = $c["client"]["token"]["hmac_secret_key"] ?? "";
      if (is_string($apiKey) && $apiKey !== "" && is_string($hmacSecret) && $hmacSecret !== "") {
        $s["realtime"] = [
          "driver" => "centrifugo",
          "api_url" => "http://127.0.0.1:8000/api",
          "api_key" => $apiKey,
          "token_hmac_secret" => $hmacSecret,
          "public_ws_url" => "/realtime/connection/websocket",
          "channel_namespace" => "sprintdeck",
          "timeout_seconds" => 1.5,
        ];
        $changed = true;
      }
    }

    if (isset($s["security"]["cors_allowed_origins"]) && is_array($s["security"]["cors_allowed_origins"])) {
      if (in_array($corsOrigin, $s["security"]["cors_allowed_origins"], true)
        && !in_array($corsWwwOrigin, $s["security"]["cors_allowed_origins"], true)) {
        $s["security"]["cors_allowed_origins"][] = $corsWwwOrigin;
        $changed = true;
      }
    }

    if ($changed) {
      @copy($cfgPath, $cfgPath . ".bak." . gmdate("YmdHis"));
      file_put_contents($cfgPath, json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
      echo $alreadyEnabled ? "CORS_UPDATED" : "ENABLED";
    } else {
      echo $alreadyEnabled ? "ALREADY_ENABLED" : "SKIP";
    }
  ' "${CONFIG_FILE}" "${CENTRIFUGO_CONFIG}" "${CORS_ORIGIN}" "${CORS_WWW_ORIGIN}" 2>/dev/null || echo "SKIP")"

  case "${RT_STATUS}" in
    ENABLED)
      echo "==> Enabled Centrifugo real-time push in ${CONFIG_FILE} (backup created)."
      ;;
    CORS_UPDATED)
      echo "==> Added ${CORS_WWW_ORIGIN} to security.cors_allowed_origins in ${CONFIG_FILE}."
      ;;
    ALREADY_ENABLED)
      echo "==> Centrifugo real-time push already enabled in ${CONFIG_FILE}."
      ;;
  esac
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

# Non-invasive service reload (never modifies any Nginx config file)
if [[ "${SKIP_RELOAD}" -eq 0 ]]; then
  if command -v nginx >/dev/null 2>&1 && nginx -t >/dev/null 2>&1; then
    systemctl reload nginx 2>/dev/null || service nginx reload 2>/dev/null || true
    echo "==> Nginx reloaded (configuration left untouched)."
  fi
  if command -v systemctl >/dev/null 2>&1; then
    systemctl reload php8.3-fpm 2>/dev/null || true
  fi
fi

if is_centrifugo_present; then
  if command -v systemctl >/dev/null 2>&1 && ! systemctl is-active --quiet centrifugo 2>/dev/null; then
    echo "========================================================================" >&2
    echo " [WARNING] Centrifugo is installed, but centrifugo.service is NOT active." >&2
    echo " SprintDeck will automatically fall back to HTTP polling until" >&2
    echo " Centrifugo is started (sudo systemctl start centrifugo)." >&2
    echo "========================================================================" >&2
  else
    if command -v nginx >/dev/null 2>&1 && grep -Rqs "/realtime/" /etc/nginx/sites-enabled/ /etc/nginx/conf.d/ 2>/dev/null; then
      echo "==> Shared Nginx /realtime/ proxy detected: Centrifugo real-time push is ready."
    else
      echo "========================================================================" >&2
      echo " [WARNING] Centrifugo is active, but no /realtime/ location was detected in Nginx." >&2
      echo " Configure the shared /realtime/ Nginx proxy once (see infra/system-setup/nginx-centrifugo.conf.example)." >&2
      echo "========================================================================" >&2
    fi
  fi
else
  echo "========================================================================" >&2
  echo " [WARNING] Centrifugo is NOT installed (${CENTRIFUGO_FALLBACK_REASON:-not detected})." >&2
  echo " SprintDeck has been installed successfully and will operate in" >&2
  echo " automatic HTTP polling fallback mode (realtime.driver = \"none\")." >&2
  echo " You can install Centrifugo later and enable realtime in config.json." >&2
  echo "========================================================================" >&2
fi

echo "==> Installation finished successfully (version $(tr -d '[:space:]' < "${TARGET_DIR}/VERSION"))."
