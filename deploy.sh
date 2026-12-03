
#!/usr/bin/env bash
set -euo pipefail

REPO_DIR="${HOME}/projects/rkey-uvic-web"
MOUNT_DIR="${HOME}/uvic-web"

if ! mountpoint -q "${MOUNT_DIR}"; then
  echo "Error: ${MOUNT_DIR} is not mounted. Mount sshfs first before deploying." >&2
  exit 1
fi

mkdir -p \
  "${MOUNT_DIR}/www" \
  "${MOUNT_DIR}/data/docs" \
  "${MOUNT_DIR}/data/cloudloop"

# Sync public web files (excluding sensitive/local files if present)
rsync -av \
  --exclude='secrets.php' \
  --exclude='*.sqlite*' \
  "${REPO_DIR}/www/" "${MOUNT_DIR}/www/"

# Sync Markdown documentation
rsync -av \
  "${REPO_DIR}/data/docs/" "${MOUNT_DIR}/data/docs/"

# Sync SQLite helper without touching secrets.php or cloudloop.sqlite
cp -v "${REPO_DIR}/data/cloudloop/db.php" "${MOUNT_DIR}/data/cloudloop/db.php"

# Apply expected permissions
chmod 600 "${MOUNT_DIR}/data/cloudloop/db.php"
chmod -R u=rwX,go=rX "${MOUNT_DIR}/data/docs"
chmod 644 "${MOUNT_DIR}/www/cloudloop/index.html" "${MOUNT_DIR}/www/cloudloop-api/.htaccess"
chmod 700 \
  "${MOUNT_DIR}/www/index.php" \
  "${MOUNT_DIR}/www/cloudloop/data.php" \
  "${MOUNT_DIR}/www/cloudloop-api/webhook.php" \
  "${MOUNT_DIR}/www/cloudloop-api/api.php"

echo "Deployment complete."
