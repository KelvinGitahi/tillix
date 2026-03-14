# Viva Trends POS — VPS Synchronization Setup Guide

This guide walks you through setting up your VPS to act as the centralized server for the POS synchronization feature. The POS background sync pushes data directly to your VPS endpoint (`/api/receive.php`).

## 1. Prerequisites
Your VPS must be running:
- **Nginx** (Web Server)
- **PHP 8.x** (with `php-sqlite3` and `php-curl` extensions installed)
- An active Subdomain pointing to your VPS IP (e.g., `sync.vivatrends.com`)
- **SSL Certificate** (Strongly recommended for securing JSON payloads. You can use Let's Encrypt / Certbot).

## 2. Deploy the Application Code to the VPS
The POS runs standalone. Deploy the exact same codebase to your VPS. 

1. Create a root directory for the app:
   ```bash
   sudo mkdir -p /var/www/viva-pos
   ```
2. Upload the `[pos]` folder contents to `/var/www/viva-pos`.
3. Give Nginx permission to read and write to the directory (critical for SQLite):
   ```bash
   sudo chown -R www-data:www-data /var/www/viva-pos
   sudo chmod -R 775 /var/www/viva-pos/database
   ```

*Note on Database: By default, the application uses SQLite. If you prefer MySQL through phpMyAdmin (PMA), you must edit [database/connection.php](file:///F:/CustomBuilds/%5Bpos%5D/database/connection.php) to use a MySQL DSN instead of the flat SQLite file.*

## 3. Configure Nginx Server Block
Create an Nginx configuration file for your subdomain.

```bash
sudo nano /etc/nginx/sites-available/viva-pos
```

Add the following configuration:
```nginx
server {
    listen 80;
    server_name sync.vivatrends.com;

    root /var/www/viva-pos;
    index index.php;

    # Important: Route all traffic properly
    location / {
        try_files $uri $uri/ =404;
    }

    # Pass PHP scripts to FastCGI server
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock; # Ensure this version matches your PHP
    }

    # Block access to the SQLite database file for security
    location ~ \.sqlite$ {
        deny all;
    }
}
```

Enable the site and restart Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/viva-pos /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

## 4. Initialization
Visit your new subdomain (`http://sync.vivatrends.com`) in your browser at least once. 
When [index.php](file:///f:/CustomBuilds/%5Bpos%5D/index.php) is accessed, the [migrate()](file:///F:/CustomBuilds/%5Bpos%5D/database/migrate.php#8-18) function automatically runs implicitly and generates the required database structure.

## 5. Connecting the Local POS to the VPS
Now that the server is online, return to the local offline tablet/device where the primary POS is running.

1. Navigate to the **Settings** tab.
2. Scroll to the **Device & Synchronization** section.
3. Check the **Enable Background Sync** parameter.
4. Input your VPS endpoint: `https://sync.vivatrends.com` (use `http://` if SSL is not active yet).
5. Specify an identical **API Key** sequence across both machines if relying on cryptographic `X-Sync-Sig` validation.
6. Click **Save Settings**.
7. Validate by clicking the **Sync Now** button. The dashboard badge should shift to "Sync ON" with a green marker.
