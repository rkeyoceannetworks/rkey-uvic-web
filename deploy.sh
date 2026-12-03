#!/usr/bin/env bash
set -euo pipefail

REPO_DIR="${HOME}/projects/rkey-uvic-web"
MOUNT_DIR="${HOME}/uvic-web"
DRY_RUN=0

for arg in "$@"; do
  case "$arg" in
    --dry-run)
      DRY_RUN=1
      ;;
    -h|--help)
      echo "Usage: $0 [--dry-run]"
      exit 0
      ;;
    *)
      echo "Unknown option: $arg" >&2
      echo "Usage: $0 [--dry-run]" >&2
      exit 1
      ;;
  esac
done

if ! mountpoint -q "${MOUNT_DIR}"; then
  echo "Error: ${MOUNT_DIR} is not mounted. Mount sshfs first before deploying." >&2
  exit 1
fi

RSYNC_OPTS=(-rlpt --no-owner --no-group --omit-dir-times)
CP_OPTS=(-v)
if [ "${DRY_RUN}" -eq 1 ]; then
  echo "Running dry run (no files or permissions will be modified on ${MOUNT_DIR})..."
  RSYNC_OPTS+=(--dry-run)
  CP_OPTS+=(-n)
fi

if [ "${DRY_RUN}" -eq 0 ]; then
  mkdir -p \
    "${MOUNT_DIR}/www" \
    "${MOUNT_DIR}/data/docs" \
    "${MOUNT_DIR}/data/cloudloop"
fi

# Sync public web files (excluding sensitive/local files if present)
rsync "${RSYNC_OPTS[@]}" \
  --exclude='secrets.php' \
  --exclude='*.sqlite*' \
  "${REPO_DIR}/www/" "${MOUNT_DIR}/www/"

# Sync Markdown documentation
rsync "${RSYNC_OPTS[@]}" \
  "${REPO_DIR}/data/docs/" "${MOUNT_DIR}/data/docs/"

# Sync SQLite helper without touching secrets.php or cloudloop.sqlite
cp "${CP_OPTS[@]}" "${REPO_DIR}/data/cloudloop/db.php" "${MOUNT_DIR}/data/cloudloop/db.php"

if [ "${DRY_RUN}" -eq 0 ]; then
  # Ensure public directories are traversable by the web server
  chmod 755 \
    "${MOUNT_DIR}/www" \
    "${MOUNT_DIR}/www/cloudloop" \
    "${MOUNT_DIR}/www/cloudloop-api"

  # Private DB helper and docs
  chmod 600 "${MOUNT_DIR}/data/cloudloop/db.php"
  chmod -R u=rwX,go=rX "${MOUNT_DIR}/data/docs"

  # Static files readable by web server
  chmod 644 \
    "${MOUNT_DIR}/www/cloudloop/index.html" \
    "${MOUNT_DIR}/www/cloudloop-api/.htaccess"
  if [ -f "${MOUNT_DIR}/www/.htaccess" ]; then
    chmod 644 "${MOUNT_DIR}/www/.htaccess"
  fi

  # PHP endpoints
  chmod 744 \
    "${MOUNT_DIR}/www/index.php" \
    "${MOUNT_DIR}/www/cloudloop/data.php" \
    "${MOUNT_DIR}/www/cloudloop-api/webhook.php" \
    "${MOUNT_DIR}/www/cloudloop-api/api.php"

  echo "Deployment complete."
else
  echo "Dry run complete."
fi
