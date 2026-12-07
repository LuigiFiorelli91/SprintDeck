#!/usr/bin/env bash
set -euo pipefail

# SprintDeck — Planning Poker Root Build & Packaging Script
# Default: production build. Pass `--env test` for test build.

ENV_MODE="production"
while [[ $# -gt 0 ]]; do
  case "$1" in
    --env)
      ENV_MODE="$2"
      shift 2
      ;;
    -h|--help)
      echo "Usage: ./build.sh [--env production|test]"
      exit 0
      ;;
    *)
      echo "Unknown option: $1" >&2
      exit 2
      ;;
  esac
done

if [[ "${ENV_MODE}" != "production" && "${ENV_MODE}" != "test" ]]; then
  echo "Error: --env must be 'production' or 'test'." >&2
  exit 2
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
VERSION="$(tr -d '[:space:]' < "${ROOT_DIR}/VERSION")"
DIST_DIR="${ROOT_DIR}/dist"
STAGE_DIR="${DIST_DIR}/_stage"
ARCHIVE_NAME="sprintdeck-${ENV_MODE}-v${VERSION}.tar.gz"

echo "==> Building SprintDeck v${VERSION} (${ENV_MODE})"

# 1. Clean dist/
rm -rf "${DIST_DIR}"
mkdir -p "${STAGE_DIR}/backend" "${STAGE_DIR}/frontend" "${STAGE_DIR}/migrations"

# 2. Build Frontend (default subpath /app/sprintdeck/ for luigifiorelli.it)
BASE_PATH="${VITE_BASE_PATH:-/app/sprintdeck/}"
echo "==> Building Frontend (${ENV_MODE}, base=${BASE_PATH})..."
(cd "${ROOT_DIR}/frontend" && npm ci --no-audit --no-fund && VITE_BASE_PATH="${BASE_PATH}" npm run build -- --mode "${ENV_MODE}")

# 3. Prepare Backend production dependencies
echo "==> Preparing Backend..."
cp -R "${ROOT_DIR}/backend/bin" "${STAGE_DIR}/backend/"
cp -R "${ROOT_DIR}/backend/public" "${STAGE_DIR}/backend/"
cp -R "${ROOT_DIR}/backend/src" "${STAGE_DIR}/backend/"
mkdir -p "${STAGE_DIR}/backend/config" "${STAGE_DIR}/backend/logs"
cp "${ROOT_DIR}/backend/config/config.template.json" "${STAGE_DIR}/backend/config/"
cp "${ROOT_DIR}/backend/composer.json" "${ROOT_DIR}/backend/composer.lock" "${STAGE_DIR}/backend/"
composer --working-dir="${STAGE_DIR}/backend" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# 4. Copy Frontend build, migrations, VERSION, changelog.json
cp -R "${ROOT_DIR}/frontend/dist/." "${STAGE_DIR}/frontend/"
cp -R "${ROOT_DIR}/migrations/." "${STAGE_DIR}/migrations/"
cp "${ROOT_DIR}/VERSION" "${ROOT_DIR}/changelog.json" "${STAGE_DIR}/"

# 5. Create compressed archive and remove all loose files in dist/
echo "==> Creating archive dist/${ARCHIVE_NAME}..."
tar -czf "${DIST_DIR}/${ARCHIVE_NAME}" -C "${STAGE_DIR}" .
rm -rf "${STAGE_DIR}"

# 6. Copy self-contained installer into dist/
cp "${ROOT_DIR}/scripts/install.sh" "${DIST_DIR}/install.sh"
chmod +x "${DIST_DIR}/install.sh"

echo "==> Build complete! Contents of dist/:"
ls -la "${DIST_DIR}"
