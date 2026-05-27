#!/usr/bin/env bash
# Build project.zip, upload via FTP (progress + speed), then trigger remote unzip.
#
# FTP settings are read from .env in the project root: PROJECT_FTP_HOST,
# PROJECT_FTP_USER, PROJECT_FTP_PASS, PROJECT_FTP_PORT (optional, default 21),
# PROJECT_FTP_REMOTE_DIR (optional).

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

# Load PROJECT_FTP_* variables from .env (safe for values with = ( ) spaces, etc.)
load_ftp_from_env() {
  local f="$1"
  [[ -f "$f" ]] || { echo "Missing ${f} (need PROJECT_FTP_* credentials)" >&2; exit 1; }
  while IFS= read -r line || [[ -n "$line" ]]; do
    line="${line%$'\r'}"
    [[ "$line" =~ ^[[:space:]]*# ]] && continue
    [[ -z "${line// }" ]] && continue
    [[ "$line" != *=* ]] && continue
    local key="${line%%=*}"
    local val="${line#*=}"
    [[ "$key" == PROJECT_FTP_* ]] || continue
    if [[ "$val" =~ ^\".*\"$ ]]; then
      val="${val:1:-1}"
      val="${val//\\\"/\"}"
    elif [[ "$val" =~ ^\'.*\'$ ]]; then
      val="${val:1:-1}"
    fi
    export "${key}"="${val}"
  done < "$f"
}

load_ftp_from_env "${ROOT}/.env"

ZIP_NAME="project.zip"
rm -f "$ZIP_NAME"

echo "Creating ${ZIP_NAME}..."
zip -q -r "$ZIP_NAME" \
  app \
  config \
  resources \
  routes \
  public/contents/js \
  database/migrations \
  public/build \
  public/contents/admin/assets/css/custom.css \
  public/contents/admin/assets/css/custom.css.map

: "${PROJECT_FTP_HOST:?PROJECT_FTP_HOST missing in .env}"
: "${PROJECT_FTP_USER:?PROJECT_FTP_USER missing in .env}"
: "${PROJECT_FTP_PASS:?PROJECT_FTP_PASS missing in .env}"

PROJECT_FTP_PORT="${PROJECT_FTP_PORT:-21}"

PROJECT_FTP_REMOTE_DIR="${PROJECT_FTP_REMOTE_DIR:-}"
if [[ -n "$PROJECT_FTP_REMOTE_DIR" ]]; then
  PROJECT_FTP_REMOTE_DIR="${PROJECT_FTP_REMOTE_DIR#/}"
  PROJECT_FTP_REMOTE_DIR="${PROJECT_FTP_REMOTE_DIR%/}"
  PROJECT_REMOTE_PATH="${PROJECT_FTP_REMOTE_DIR}/${ZIP_NAME}"
else
  PROJECT_REMOTE_PATH="${ZIP_NAME}"
fi

PROJECT_REMOTE_URL="ftp://${PROJECT_FTP_HOST}:${PROJECT_FTP_PORT}/${PROJECT_REMOTE_PATH}"

upload_with_pv() {
  # Live progress bar + current throughput (MiB/s) and ETA
  pv "$ZIP_NAME" | curl -fS --ftp-pasv \
    -T - \
    --user "${PROJECT_FTP_USER}:${PROJECT_FTP_PASS}" \
    --connect-timeout 60 \
    "$PROJECT_REMOTE_URL"
}

upload_with_curl_only() {
  curl -fS --ftp-pasv \
    -T "$ZIP_NAME" \
    --user "${PROJECT_FTP_USER}:${PROJECT_FTP_PASS}" \
    --connect-timeout 60 \
    --progress-bar \
    -w $'\nAverage upload speed: %{speed_upload} bytes/s  Total time: %{time_total}s  Uploaded: %{size_upload} bytes\n' \
    "$PROJECT_REMOTE_URL"
}

echo "Uploading to ${PROJECT_REMOTE_URL} ..."
if command -v pv >/dev/null 2>&1; then
  upload_with_pv
  echo "Upload finished."
else
  upload_with_curl_only
fi

echo "Calling unzip endpoint..."
DEPLOY_URL="https://v2api.bme.com.bd/deploy-project"
tmp_headers="$(mktemp -t deploy_headers.XXXXXX)"
tmp_body="$(mktemp -t deploy_body.XXXXXX)"

http_code="$(
  curl -sS \
    --connect-timeout 60 \
    --max-time 300 \
    -D "$tmp_headers" \
    -o "$tmp_body" \
    -w "%{http_code}" \
    "$DEPLOY_URL" || echo "000"
)"

echo
echo "HTTP status: ${http_code}"
echo
echo "--- response headers ---"
cat "$tmp_headers" || true
echo
echo "--- response body ---"
cat "$tmp_body" || true
echo

rm -f "$tmp_headers" "$tmp_body"

if [[ ! "$http_code" =~ ^2[0-9][0-9]$ ]]; then
  echo "Deploy endpoint failed: ${DEPLOY_URL}" >&2
  exit 1
fi

echo "Done."
