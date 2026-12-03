# UVic Self-Serve Website Reference (`web.uvic.ca/~rkey`)

## 1. Live URLs & Server Architecture
* **Production URL (`www/`):** `https://web.uvic.ca/~rkey/`
* **Live Staging URL (`www-dev/`):** `https://web.uvic.ca:8443/~rkey/` *(served on a separate VirtualHost—does **not** inherit `www/.htaccess` automatically)*
* **HTTP Method Limit:** Apache enforces `Require method GET POST OPTIONS` on both `www/` and `www-dev/` (`PUT`, `PATCH`, and `DELETE` return `403`/`405`).
* **Default Directory Index:** `index.php`, `index.html`, `index.htm`, `index.cgi`, `index.pl`, `index.tcl` *(add `DirectoryIndex index.py` to `.htaccess` if using `index.py`)*.
* **Account Directories (`/home/rkey` → `/home8/39/rkey`):**
  * `www/` (`drwxr-xr-x` `rkey:apachsrv`) — Production web root.
  * `www-dev/` — Staging web root served on port `8443`.
  * `data/` (`drwxr-x---` `rkey:apachsrv`) — Private storage outside the web root; completely unreachable via HTTP and unreadable by other UVic accounts on the server. Store SQLite databases, `.env`/secrets, virtual environments, logs, and archived diagnostic scripts here.

---

## 2. Runtimes: PHP & Python Execution Rules
All dynamic scripts run under your own NetLink UID/GID (`101616` / `rkey`) via UVic's custom `mod_suphp` wrapper (`/usr/local/sbin/suphp_wrapper`).

| Runtime | Version | Setup & Extension | Permissions | Execution Details |
| :--- | :--- | :--- | :--- | :--- |
| **PHP** | `8.2.36` | `.php` *(native)* | `700` or `740` | Proxied by `suphp_wrapper` (`x-httpd-php`) to your isolated per-user `fpm-fcgi` socket (`/run/php-fpm/rkey.sock`). Subprocess functions (`shell_exec`, `proc_open`) are enabled. |
| **Python (Default)** | `3.11.13` | `.py` *(no `.htaccess` override)* | `700` or `744` | `suphp_wrapper` (`x-httpd-py`) runs `/usr/bin/python "$script"`, **ignoring** `#!` shebang lines. |
| **Python 3.12 / `venv`** | `3.12.16` | `.cgi` **OR** `.py` with `AddHandler x-httpd-cgi .py` in `.htaccess` | **`700` or `755`** *(executable, Unix `LF`)* | `suphp_wrapper` (`x-httpd-cgi`) executes the script directly so line 1 (`#!/usr/bin/python3.12` or `#!/home/rkey/data/venv/bin/python`) is respected. |

> **Critical `.htaccess` Warning:** **Never** add `AddHandler cgi-script .py` (from generic Apache guides). Using `cgi-script` bypasses `mod_suphp` and triggers Red Hat's built-in `suEXEC`, which immediately fails with a `500 Internal Server Error` because `/home/rkey` is a symlink using `www/` instead of `public_html/`. Always keep the default `x-httpd-py` handler or use `AddHandler x-httpd-cgi .py`.

* **CGI Output Rule for Python:** Every web-accessible `.py` or `.cgi` script must print HTTP headers followed by a blank line (`Content-Type: text/html; charset=utf-8\r\n\r\n`) before any body output, and must use Unix (`LF`) line endings.

---

## 3. Security, CAS Authentication & Permissions
Access is gated by UVic's Central Authentication Service (`mod_auth_cas`), enforcing UVic Single Sign-On and Duo MFA before scripts execute.

* **Protect BOTH `www/.htaccess` AND `www-dev/.htaccess`:**
  ```apache
  AuthType CAS
  Require user rkey kpb
  ```
  Copy this file to `www-dev/.htaccess` as well so your port `8443` staging site isn't left open to the internet.
* **Reading the Authenticated User:**
  * **PHP:** `$_SERVER['REMOTE_USER']`
  * **Python:** `os.environ.get("REMOTE_USER")`
* **Recommended Permissions (Multi-Tenant Hardening):**
  Because other UVic users share the host, avoid world-readable (`o+r`) permissions on code containing logic or internal paths, and **never** make files or folders world-writable (`777`/`666`, which `suPHP` blocks with a `500` error):
  * `www/` and public asset subfolders: `750` (`rkey:apachsrv`) or `755`
  * `.htaccess` and static `.html`/`.css` files: `740` or `640` *(when group is `apachsrv`; otherwise `644`)*
  * `.php`, `.py`, and `.cgi` scripts: `700` or `750` *(runs as `rkey`, so Apache does not need world-read on script source)*
  * Private files/folders in `data/` (SQLite DBs, archived diagnostics): `700` for folders, `600` for files

---

## 4. Network Access & Mounting from Debian (`sshfs`)
* **Browser (`HTTPS`):** Accessible worldwide (`443` for `www/`, `8443` for `www-dev/`) behind UVic CAS + Duo.
* **SFTP (`web.uvic.ca`):** Interactive SSH shell access is disabled; file transfers require campus Wi-Fi (`UVic` / `eduroam`) or UVic VPN:
  ```bash
  sudo openconnect --useragent=AnyConnect --protocol=anyconnect https://vpn.uvic.ca -u rkey
  ```

### Mounting & Editing Workflow (`sshfs`)
Desktop file managers (Nemo/Nautilus) fail on UVic's interactive Duo prompt. Mount via `sshfs` so Dolphin, your IDE, or bash can edit directly:

1. **Mount the server** *(connect to UVic VPN first if off-campus)*:
   ```bash
   mkdir -p ~/uvic-web
   sshfs rkey@web.uvic.ca: ~/uvic-web
   ```
   *(Enter your NetLink passphrase, type `1` at the Duo prompt, and approve the push.)*

2. **Edit, stage, and set permissions:**
   Test changes in `~/uvic-web/www-dev` (`https://web.uvic.ca:8443/~rkey/`) before moving to `~/uvic-web/www`:
   ```bash
   chmod 700 ~/uvic-web/www/yourfile.php
   ```

3. **Archive offline tools safely in `data/`:**
   Move diagnostic probes out of `www/` and `www-dev/` into `~/uvic-web/data/diag-archive/` (`chmod 600`) when not actively debugging.

4. **Unmount cleanly when finished:**
   ```bash
   fusermount3 -u ~/uvic-web
   ```