# rkey-uvic-web

Personal UVic webspace (`https://web.uvic.ca/~rkey/`) hosting a private workspace hub, a Markdown documentation viewer, and a Ground Control Cloudloop satellite telemetry dashboard.

## Workspace Structure

* **`www/`** — Public-facing web root (protected by UVic CAS + Duo MFA via `www/.htaccess`).
  * `index.php` — Main workspace landing page.
  * `md.php` — Browser-based Markdown viewer for files in `data/docs/`.
  * `cloudloop/` — Satellite Fleet Dashboard UI (`index.html`) and JSON feed (`data.php`).
  * `cloudloop-api/` — CAS-exempt webhook receiver (`webhook.php`) and query API (`api.php`), protected by `WEBHOOK_SECRET`.
* **`data/`** — Private directory outside the web root.
  * `data/docs/` — Markdown documentation files (see `cloudloop-dashboard.md` for full Cloudloop details).
  * `data/cloudloop/` — SQLite database helper (`db.php`), secret config (`secrets.php`), and SQLite database (`cloudloop.sqlite`).

## Mounting the Live Webspace (`sshfs`)

On `codardebian`, mount the UVic webspace to `~/uvic-web`:

```bash
# Mount (replace host with your UVic SSH host if different)
sshfs rkey@unix.uvic.ca: ~/uvic-web

# Unmount cleanly when finished
fusermount -u ~/uvic-web
```

## Managing UVic CAS Access (`www/.htaccess`)

Access to `https://web.uvic.ca/~rkey/` is restricted by UVic NetLink ID in `www/.htaccess`. To add or remove authorized users, update the `Require user` line (e.g., `Require user rkey kpb`) and copy the updated `.htaccess` to `~/uvic-web/www/.htaccess`.

*(Note: `www/cloudloop-api/.htaccess` intentionally overrides CAS with `AuthType None` so external webhooks can connect using `WEBHOOK_SECRET`.)*

## Development & Deployment Workflow

Always run Git commands locally in `~/projects/rkey-uvic-web/`—never inside the `~/uvic-web/` `sshfs` mount.

1. Edit files locally in `~/projects/rkey-uvic-web/`.
2. Copy updated files to `~/uvic-web/` and verify in the browser.
3. Commit and push to GitHub:
   ```bash
   cd ~/projects/rkey-uvic-web
   git add .
   git commit -m "Describe your change"
   git push
   ```

### Files Excluded from Git (`.gitignore`)
The following live files are managed manually on the server and must never be committed:
* `data/cloudloop/secrets.php`
* `data/cloudloop/*.sqlite*`
