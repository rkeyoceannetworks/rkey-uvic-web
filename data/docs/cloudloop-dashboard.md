# Satellite Fleet Dashboard (Cloudloop)

Live telemetry dashboard, webhook receiver, and query API for Ground Control Cloudloop, hosted on UVic self-serve web hosting (`web.uvic.ca/~rkey`) using PHP 8.2 and SQLite.

## Architecture Overview

To keep the dashboard private while allowing automated external `POST` webhooks from Ground Control Cloudloop, the application is split into three directories:

* **`~/data/cloudloop/` (Private, outside web root):** Stores the SQLite database, shared database helper, and secret token. Not directly accessible via HTTP.
* **`~/www/cloudloop/` (UVic CAS + Duo MFA protected):** Hosts the browser dashboard UI and its JSON data feed. Inherits authentication from `www/.htaccess`.
* **`~/www/cloudloop-api/` (CAS-exempt, token-protected):** Uses a local `.htaccess` to bypass UVic CAS so external services can connect. Every request is authenticated via a shared secret token (`WEBHOOK_SECRET`).

---

## File Reference

| File Path | Purpose | Permissions | Tracked in Git? |
| :--- | :--- | :--- | :--- |
| `data/cloudloop/db.php` | Loads `secrets.php`, initializes the SQLite `cloudloop_data` table, and provides `get_db()` and `check_secret()`. | `600` | Yes |
| `data/cloudloop/secrets.php` | Returns the associative array containing `WEBHOOK_SECRET`. | `600` | **No** (`.gitignore`) |
| `data/cloudloop/secrets.example.php` | Template showing the expected format of `secrets.php`. | `600` | Yes |
| `data/cloudloop/cloudloop.sqlite` | SQLite database storing raw JSON payloads and UTC timestamps (`received_at`). Created automatically on first request. | `600` | **No** (`.gitignore`) |
| `www/cloudloop/index.html` | Dashboard UI. Fetches `data.php`, renders the telemetry table, and runs the client-side smart payload decoder. | `644` | Yes |
| `www/cloudloop/data.php` | Returns the 50 most recent transmissions as JSON for the dashboard. Requires an active UVic CAS session (`REMOTE_USER`). | `700` | Yes |
| `www/cloudloop-api/.htaccess` | Disables UVic CAS (`AuthType None` / `Require all granted`) for the API folder only. | `644` | Yes |
| `www/cloudloop-api/webhook.php` | Accepts `POST` JSON payloads from Cloudloop, validates `X-Webhook-Secret` (or `?token=`), and inserts rows into SQLite. | `700` | Yes |
| `www/cloudloop-api/api.php` | External `GET` API for querying up to 500 records by `device_id`, `start_date`, and `end_date`. Validates `X-API-Key` (or `?token=`). | `700` | Yes |

---

## How It Is Used

### 1. Viewing the Dashboard
Open `https://web.uvic.ca/~rkey/cloudloop/` (or click **Satellite Fleet Dashboard** from the main workspace index) and sign in via UVic CAS.

* Click **Refresh Data** to pull the latest 50 transmissions.
* Click **Show Full JSON** on any row to expand the raw Cloudloop payload.
* **Smart Payload Decoding:** The browser automatically inspects the `message` field and decodes:
  * **Hex:** Decodes printable ASCII hex strings or flags non-printable hex as binary.
  * **Base64:** Decodes printable Base64 text or flags binary payloads.
  * **Gzipped Base64:** Detects Gzip magic bytes (`1F 8B`) and decompresses them in-browser using `DecompressionStream`.

### 2. Sending Webhooks (Ground Control Cloudloop)
Configure Cloudloop to `POST` JSON payloads to:

* **URL:** `https://web.uvic.ca/~rkey/cloudloop-api/webhook.php`
* **Auth:** Send header `X-Webhook-Secret: <WEBHOOK_SECRET>` (or append `?token=<WEBHOOK_SECRET>` to the URL).

### 3. Querying the External API
Send a `GET` request with `X-API-Key: <WEBHOOK_SECRET>` (or `?token=<WEBHOOK_SECRET>`) to `https://web.uvic.ca/~rkey/cloudloop-api/api.php`.

Optional query parameters:
* `device_id` — Substring match against `raw_payload`
* `start_date` — `YYYY-MM-DD` (inclusive from `00:00:00` UTC)
* `end_date` — `YYYY-MM-DD` (inclusive through `23:59:59` UTC)

Example:
```bash
curl "[https://web.uvic.ca/~rkey/cloudloop-api/api.php?device_id=TEST-01&start_date=2026-01-01](https://web.uvic.ca/~rkey/cloudloop-api/api.php?device_id=TEST-01&start_date=2026-01-01)" \
  -H "X-API-Key: YOUR_SECRET_HERE"
```

---

## Maintenance & Operations

### Testing the Webhook Endpoint
Verify that unauthorized requests are rejected (`401`) and valid requests succeed (`200`):

```bash
# Should return {"error":"Unauthorized"}
curl -X POST "[https://web.uvic.ca/~rkey/cloudloop-api/webhook.php](https://web.uvic.ca/~rkey/cloudloop-api/webhook.php)" \
  -H "Content-Type: application/json" \
  -d '{"device_id":"BAD-TEST"}'

# Should return {"status":"success"}
curl -X POST "[https://web.uvic.ca/~rkey/cloudloop-api/webhook.php](https://web.uvic.ca/~rkey/cloudloop-api/webhook.php)" \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Secret: YOUR_SECRET_HERE" \
  -d '{"device_id":"LIVE-TEST","status":"OK","message":"48656c6c6f2055566963"}'
```

### Rotating the Webhook Secret
1. Edit `~/uvic-web/data/cloudloop/secrets.php` and update `'WEBHOOK_SECRET'`.
2. Update the matching secret in Ground Control Cloudloop and any external scripts calling `api.php`.
3. Never commit `secrets.php` to Git.

### Backing Up or Resetting the Database
* **Backup:** Copy `~/uvic-web/data/cloudloop/cloudloop.sqlite` to a local backup directory on Debian.
* **Reset (Clean Slate):** Delete `~/uvic-web/data/cloudloop/cloudloop.sqlite`. The next request to `webhook.php`, `data.php`, or `api.php` will automatically recreate an empty database with the required schema.

### Restoring File Permissions
If permissions are ever altered after copying files over `sshfs`, reset them with:

```bash
chmod 700 ~/uvic-web/data/cloudloop
chmod 600 ~/uvic-web/data/cloudloop/db.php ~/uvic-web/data/cloudloop/secrets.php
chmod 755 ~/uvic-web/www/cloudloop ~/uvic-web/www/cloudloop-api
chmod 644 ~/uvic-web/www/cloudloop/index.html ~/uvic-web/www/cloudloop-api/.htaccess
chmod 700 ~/uvic-web/www/cloudloop/data.php \
          ~/uvic-web/www/cloudloop-api/webhook.php \
          ~/uvic-web/www/cloudloop-api/api.php
```

### Git Workflow
All Git operations are performed locally in `~/projects/rkey-uvic-web` (never directly inside the `~/uvic-web` `sshfs` mount).

1. Edit files in `~/projects/rkey-uvic-web/`.
2. Copy updated files to `~/uvic-web/` and verify in the browser.
3. Commit and push from `~/projects/rkey-uvic-web/` (`git add`, `git commit`, `git push`).