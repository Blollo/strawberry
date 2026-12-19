#!/usr/bin/env bash
# Build the site and upload it over FTPS without touching production data.
#
# Safe by design:
#   - Site text lives in MySQL; this script never connects to the database.
#   - uploads/ (images added through the admin) is never uploaded or deleted.
#   - images/ (bundled default images) is never uploaded: the admin replaces
#     them, so a fresh server needs them copied once by hand.
#   - Dropped FTP connections are retried with backoff instead of failing.
#   - config/config.php (production credentials) is never uploaded or deleted.
#   - Nothing on the server is deleted; files are only added or overwritten.
#   - index.html is uploaded last, so visitors never get a page whose
#     scripts are not on the server yet.
#
# Credentials go in .env.local (git-ignored):
#   DEPLOY_HOST=ftp.example.com
#   DEPLOY_USER=username
#   DEPLOY_PASS=password
#   DEPLOY_PATH=/giustiriccardo.it
#
# Usage:
#   scripts/deploy.sh            build, test and deploy
#   scripts/deploy.sh --dry-run  build, test and list what would be uploaded
set -euo pipefail

cd "$(dirname "$0")/.."

DRY_RUN=""
[[ "${1:-}" == "--dry-run" ]] && DRY_RUN="--dry-run"

if ! command -v lftp >/dev/null; then
  echo "lftp is required: sudo pacman -S lftp" >&2
  exit 1
fi

if [[ -f .env.local ]]; then
  set -a; source .env.local; set +a
fi
: "${DEPLOY_HOST:?Set DEPLOY_HOST in .env.local}"
: "${DEPLOY_USER:?Set DEPLOY_USER in .env.local}"
: "${DEPLOY_PASS:?Set DEPLOY_PASS in .env.local}"
: "${DEPLOY_PATH:?Set DEPLOY_PATH in .env.local}"

echo "==> Testing"
npm test

echo "==> Building"
rm -rf dist/production
npm run build

BUILD=dist/production/public
# Never ship local uploads or a local config, even if they ended up in the build.
find "$BUILD/uploads" -mindepth 1 ! -name .htaccess -delete 2>/dev/null || true
rm -f "$BUILD/config/config.php" "$BUILD/config/.env"
find "$BUILD/app-logs" -mindepth 1 ! -name .htaccess -delete 2>/dev/null || true

echo "==> Uploading to $DEPLOY_HOST:$DEPLOY_PATH ${DRY_RUN:+(dry run)}"
LFTP_PASSWORD="$DEPLOY_PASS" lftp --env-password -u "$DEPLOY_USER" "$DEPLOY_HOST" <<EOF
set ftp:ssl-force true
set ssl:verify-certificate true
set net:timeout 30
set net:max-retries 8
set net:reconnect-interval-base 5
set net:reconnect-interval-multiplier 2
set net:reconnect-interval-max 60
mirror --reverse --verbose --no-perms $DRY_RUN \
  --exclude-glob index.html \
  --exclude ^uploads/ \
  --exclude ^images/ \
  --exclude-glob .env \
  --exclude ^config/config\.php$ \
  --exclude ^app-logs/php-error\.log$ \
  "$BUILD" "$DEPLOY_PATH"
$( [[ -z "$DRY_RUN" ]] && echo "put -O \"$DEPLOY_PATH\" \"$BUILD/index.html\"" || echo "echo 'Would upload index.html'" )
bye
EOF

echo "==> Done"
