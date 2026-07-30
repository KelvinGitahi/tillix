# Tillix POS — InfinityFree Deployment Guide

This guide walks through deploying Tillix POS to InfinityFree's free LAMP hosting for a client demo.

## Prerequisites

- InfinityFree account (free tier)
- A domain/subdomain pointed to InfinityFree or using their `infinityfreeapp.com` domain
- Tillix source code (this repo, branch `feature/kelvin-infinityfree-deploy`)

## Step 1 — Create the MySQL Database in vPanel

1. Log in to InfinityFree's vPanel at `https://panel.infinityfree.com/`
2. Navigate to **MySQL Databases**
3. Create a new database (e.g. `tillix`) and note the database name, username, and password
4. Create a MySQL user and assign it to the database with all privileges
5. **Record these credentials** — you'll need them for `config.local.php`

   | Field | Where to find it |
   |-------|-----------------|
   | DB Host | VPanel → MySQL → "MySQL server" (usually `localhost`) |
   | DB Port | Default `3306` |
   | DB Name | The database name you created |
   | DB User | The MySQL user you created |
   | DB Pass | The password you set |

## Step 2 — Create `config.local.php` (Local Override)

Before uploading, create a `config.local.php` file in the repo root (same directory as `config.php`):

```php
<?php
// Switch to MySQL for InfinityFree
define('DB_DRIVER', 'mysql');
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'if0_xxxxx_tillix');   // replace with your actual DB name
define('DB_USER', 'if0_xxxxx_tillix');   // replace with your actual DB user
define('DB_PASS', 'your_mysql_password'); // replace with your actual password
```

> **Important:** `config.local.php` is gitignored — it will never be committed. This is by design. The same file (but with `DB_DRIVER = 'sqlite'`) does not need to exist for local SQLite development.

## Step 3 — Upload via FTP to `htdocs`

1. Use any FTP client (FileZilla, WinSCP, or the InfinityFree File Manager)
2. Connect to your InfinityFree account
3. Upload **all files** to the `htdocs` directory (NOT `public_html` — InfinityFree uses `htdocs`)
4. Key directories to preserve:
   - `api/`
   - `database/`
   - `includes/`
   - `assets/`
   - `pages/`
   - Root files: `index.php`, `config.php`, `manifest.json`, `sw.js`

**Do NOT upload:**
- `config.local.php` — create this directly on the server via File Manager after upload, or upload it and it will work (it's gitignored locally but exists on the server)
- `data/` directory — SQLite files are unreliable on InfinityFree

## Step 4 — Run the Migration Against MySQL

After uploading, trigger the migration from the command line or by visiting the app:

### Option A — Via the app (recommended)
Just visit `https://your-domain.infinityfreeapp.com/` in a browser. The app calls `migrate()` on every request if tables are missing. The migration will create all MySQL tables automatically.

### Option B — Via cron-job.org (for scheduled sync)
If you plan to use the background sync feature, set up an external cron job:

1. Go to [cron-job.org](https://cron-job.org/) (free tier)
2. Create a new job with URL `https://your-domain.infinityfreeapp.com/api/sync?action=run`
3. Set frequency (e.g., every 15 minutes)

> **Note:** InfinityFree's free tier does not include real cron. The sync engine is designed to be triggered on-demand from the Settings UI or by an external cron service like cron-job.org.

## Step 5 — Seed Demo Data (Optional)

For a client demo with sample data, visit:

```
https://your-domain.infinityfreeapp.com/?page=api/seed_demo
```

Or run it from the app's Settings page if a seed option exists. Alternatively, trigger it manually by visiting the page that runs `seedDemoData()`.

## Step 6 — Smoke Test Checklist

Before handing the URL to the client, verify:

- [ ] **Login**: Open the app URL, log in as admin (PIN: `1234`)
- [ ] **POS screen**: Navigate to "New Sale", add a product, complete a test order
- [ ] **Orders list**: Verify the test order appears in the Orders view
- [ ] **Reports**: Check the Dashboard and Sales reports show the test data
- [ ] **Settings**: Verify business settings can be read and updated
- [ ] **Sync**: If sync is enabled, verify the sync endpoint is reachable (no PHP fatal errors)
- [ ] **Mobile/PWA**: Add the app to home screen on a phone — service worker should register

## Step 7 — Remove `config.local.php` After Testing (Optional)

Once the demo is over and you want to keep the app stable:
1. Delete `config.local.php` from the server (since it's not tracked in git, it won't affect the repo)
2. Keep `DB_DRIVER = 'sqlite'` as the default in `config.php`
3. For future MySQL deploys, recreate `config.local.php` with MySQL settings

## InfinityFree-Specific Notes

| Constraint | Impact on Tillix | Mitigation |
|---|---|---|
| No SSH | Can't run CLI scripts remotely | Use browser triggers or cron-job.org |
| No real cron | Background sync needs external trigger | cron-job.org hits `api/sync` endpoint |
| `exec()`/`shell_exec()` disabled | Some scripts won't work | Tillix doesn't use any of these (only `curl_exec`) |
| `htdocs` web root (not `public_html`) | Upload path differs from typical LAMP | Upload to `htdocs/` directory |
| SQLite files get deleted/corrupted | Must use MySQL on live site | `DB_DRIVER = 'mysql'` in `config.local.php` |
| Free tier limitations | No persistent background processes | Sync runs on-demand, not as a daemon |

## File Change Summary

| File | Change |
|------|--------|
| `config.php` | Added `DB_DRIVER`, MySQL config constants, `config.local.php` loading |
| `config.local.php` | New (gitignored) — local overrides, created per-environment |
| `config.local.php.example` | New — template showing what to configure |
| `.gitignore` | Added `config.local.php` |
| `database/connection.php` | Rewritten to branch on `DB_DRIVER` (SQLite vs MySQL) |
| `includes/db_helpers.php` | New — driver-aware helpers (`dbUpsert`, `dbConcat`, `dbDateOffset`, `dbColumnExists`, etc.) |
| `includes/helpers.php` | `setSetting()` now uses `dbUpsert()` |
| `api/settings.php` | UPSERT uses `dbUpsert()`, MySQL backup disabled |
| `api/orders.php` | String concat uses `dbConcat()` |
| `api/reports.php` | Date offset uses `dbDateOffset()` |
| `api/sync.php` | Column introspection uses `dbColumnExists()` |
| `database/migrate.php` | Selects `schema_mysql.sql` for MySQL driver |
| `database/seed_demo.php` | Uses `dbUpsert()` for settings, `db_helpers.php` included |
| `database/schema_mysql.sql` | New — full MySQL schema reconciled with `schema.sql` |
| `database/schema_mysql_vps.sql` | Kept as-is — superseded by `schema_mysql.sql` |