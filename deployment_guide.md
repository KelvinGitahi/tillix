# Tillix POS — Developer & Deployment Guide 📘

This guide covers deployment procedures, application architecture, launcher configuration, and building distribution packages for client installations.

---

## 1. Quick Client Deployment Walkthrough

To deploy Tillix POS to a client machine (e.g., Windows 10/11 POS Terminal):

### Step 1: Extract & Position
1. Extract the release ZIP (`Tillix_POS_v2.0.0_xxxxxx.zip`) to a permanent folder on the client PC:
   ```text
   C:\TillixPOS\
   ```

### Step 2: Create Desktop & Taskbar Shortcut
1. Open PowerShell inside `C:\TillixPOS\` (or right-click `Create-Shortcut.ps1` and select **Run with PowerShell**):
   ```powershell
   .\Create-Shortcut.ps1
   ```
2. A shortcut named **Tillix POS** will be created on the client's Desktop.
3. Right-click the desktop shortcut and select **Pin to Taskbar** or **Pin to Start**.

### Step 3: First Launch & Initial Login
1. Click the Taskbar icon or double-click `launch.vbs`.
2. The app will launch in a clean, frameless window (via MS Edge or Chrome `--app` mode).
3. **Default Admin Login**:
   - **PIN**: `1234`
4. Navigate to **Settings**:
   - Set **Business Name**, **Address**, **Phone**, and **Receipt Footer**.
   - Configure **Modules** (turn Services, Staff, or Clients on/off depending on client requirements).

---

## 2. Architecture & Launcher Mechanisms

### Native App Windows Launcher Flow
```
[User clicks Taskbar / launch.vbs]
            │
            ▼
   WScript (launch.vbs) ──> Runs hidden (WindowStyle = 0, no CMD prompt)
            │
            ▼
     launcher.bat
            │
            ├── 1. Kills stale PHP process on port 8080 (if any)
            ├── 2. Runs `php database/migrate.php` (creates tables & seeds defaults)
            ├── 3. Starts background server `php -S localhost:8080`
            └── 4. Launches Standalone App Window:
                   - Detects MS Edge (`msedge.exe`) [Preferred]
                   - Fallback: Google Chrome (`chrome.exe`)
                   - Flag: `--app=http://localhost:8080`
                   - Flag: `--user-data-dir="%LocalAppData%\TillixPOS\EdgeProfile"`
```

### Why `--app` mode?
- Removes browser tabs, address URL bar, navigation buttons, and bookmarks bar.
- Maintains dedicated window dimensions (`1366x768`).
- Isolated user data directory prevents session contamination from regular browsing.

---

## 3. Data Safety & Migration Mechanics

The database migration system (`database/migrate.php`) executes automatically every time the app launches.

### Migration Safety Rules
- **Schema**: `database/schema.sql` uses `CREATE TABLE IF NOT EXISTS`. Existing tables, columns, and records are **never dropped or modified**.
- **Initial Data Seeding**: `seedDefaults()` checks:
  ```php
  $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
  if ($count > 0) return;
  ```
  If any user exists (e.g. client data already present), seeding terminates immediately.
- **Settings Integrity**: Uses `dbInsertIgnore()`, which only inserts missing setting keys without touching existing client values.

---

## 4. Building Distribution Packages

Whenever you make code updates or prepare a release for a new client:

1. Run the build script in PowerShell:
   ```powershell
   .\build.ps1
   ```
2. The script will:
   - Staging essential core files (`api/`, `assets/`, `database/`, `includes/`, `pages/`, `config.php`, `index.php`, launchers, etc.).
   - Exclude development files (`.git`, test scripts, workspace files, logs, sample databases).
   - Generate a timestamped, production-ready ZIP archive in the project root:
     `Tillix_POS_v2.0.0_YYYYMMDD_HHMMSS.zip`

---

## 5. Troubleshooting & Maintenance

| Symptom | Cause | Solution |
|---------|-------|----------|
| Server port conflict (8080 in use) | Another app using port 8080 | `launcher.bat` automatically kills existing port 8080 PHP processes on boot. Alternatively, edit `APP_PORT` in `config.php` and `launcher.bat`. |
| Black console window stays open | Launched via `launcher.bat` directly | Always launch via `launch.vbs` or the created shortcut. |
| Error log location | Server error reporting | Check `data/tillix_errors.log` for php error details. |
| DB reset / Clean demo install | Re-seeding required for demo | Run `php database/seed_demo.php` from terminal. |
