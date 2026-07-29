# Tillix POS — VPS Synchronization Setup Guide

This guide walks through deploying the VPS sync receiver so your local Tillix POS
can push data to a remote server in the background.

## Prerequisites

- A Linux VPS with PHP 8.x + MySQL/MariaDB + Nginx
- An active subdomain pointing to your VPS IP (e.g., `sync.yourdomain.com`)
- SSH access to the server

---

## Step 1: Upload the receiver

1. SSH into your VPS and create the app directory:
   ```bash
   sudo mkdir -p /var/www/tillix-vps
   ```
2. Upload `api/vps_receive.php` and `database/schema_mysql_vps.sql` to `/var/www/tillix-vps/api/`.

3. Set correct permissions:
   ```bash
   sudo chown -R www-data:www-data /var/www/tillix-vps
   sudo chmod -R 775 /var/www/tillix-vps
   ```

---

## Step 2: Import the MySQL schema

```bash
mysql -u YOUR_DB_USER -p YOUR_DB_NAME < /var/www/tillix-vps/api/../database/schema_mysql_vps.sql
```

---

## Step 3: Configure Nginx

```bash
sudo nano /etc/nginx/sites-available/tillix-vps
```

Paste this config (adjust domain and paths as needed):

```nginx
server {
    listen 80;
    server_name sync.yourdomain.com;

    root /var/www/tillix-vps;
    index index.php;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
    }
}
```

Enable and reload:
```bash
sudo ln -s /etc/nginx/sites-available/tillix-vps /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

---

## Step 4: Configure the POS

1. Open Tillix POS → **Settings** → **Remote Sync**
2. Set **VPS URL** to `https://sync.yourdomain.com`
3. Set **API Key** (must match `VPS_API_KEY` env var on the server)
4. Set **Enable Sync** = Enabled
5. Click **Save Settings**
6. Click **Sync Now** to test the first sync

---

## Step 5: (Optional) SSL via Certbot

```bash
sudo certbot --nginx -d sync.yourdomain.com
```

Visit `https://sync.yourdomain.com` — you should see a 404 (the receiver only accepts POST).

---

## Background Sync via Windows Scheduled Task

Run `setup_sync_task.bat` as Administrator once to register a Windows Scheduled Task
that will call `sync_task.bat` every 15 minutes automatically, even when the POS app
is closed.

To uninstall:
```
schtasks /delete /tn "TillixSync" /f
```
