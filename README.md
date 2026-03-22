# ⛏ Creeper Panel — Minecraft Server Dashboard

A self-hosted, modern, minimalist management dashboard for your Minecraft servers.

---

## Features

| Panel | What it does |
|-------|-------------|
| **Overview** | Live server cards: TPS, players, status. One-click Start/Restart via systemd |
| **Terminal** | Full SSH shell access (polling-based, no WebSocket server required) |
| **File Manager** | SFTP browser with in-browser editor and download |
| **Databases** | MySQL/MariaDB, SQLite, and MongoDB browser + query runner |
| **Players** | Live player list across all servers. Kick, ban, message from the dashboard |

---

## Server Requirements

### PHP (web server running the panel)
```
PHP 8.1+
php-ssh2       (PECL: pecl install ssh2)
php-pdo
php-pdo_mysql
php-sqlite3
php-mongodb    (optional: pecl install mongodb)
mongodb/mongodb Composer package (optional, for MongoDB support)
```

### Each Minecraft server (VPS/dedicated)
- SSH access with key-based auth from the web server
- systemd services named `mc-<server_id>` (e.g. `mc-survival`, `mc-hub`)
- RCON enabled in `server.properties`:
  ```
  enable-rcon=true
  rcon.port=25575
  rcon.password=your_rcon_password
  ```
- `ttyd` installed (optional, for a better terminal experience)

---

## Installation

### 1. Clone / upload the files
```bash
# Upload to your web root, e.g.:
/var/www/html/panel/
```

### 2. Install PHP extensions
```bash
# Ubuntu/Debian
sudo apt install php8.1 php8.1-dev libssh2-1-dev
sudo pecl install ssh2
echo "extension=ssh2.so" >> /etc/php/8.1/apache2/php.ini
sudo systemctl restart apache2
```

### 3. Configure your servers
Edit **`config.php`** — every option is documented in the file:
```php
define('DASHBOARD_PASSWORD', 'your_secure_password');

$SERVERS = [
    'survival' => [
        'label'   => 'Survival',
        'type'    => 'paper',
        'color'   => '#22C55E',
        'host'    => '10.0.0.2',           // Server IP
        'ssh'     => [
            'port' => 22,
            'user' => 'minecraft',
            'key'  => '/var/www/.ssh/id_rsa',  // Path to SSH private key
        ],
        'rcon'    => ['port' => 25575, 'password' => 'rcon_pass'],
        'mc_port' => 25565,
        'dir'     => '/opt/minecraft/survival',
    ],
];
```

### 4. Set up SSH key auth
```bash
# On the panel server — generate a key if you don't have one
ssh-keygen -t ed25519 -f /var/www/.ssh/id_rsa -N ""
chown www-data:www-data /var/www/.ssh/id_rsa*

# On EACH Minecraft server — add the public key
cat /var/www/.ssh/id_rsa.pub >> ~/.ssh/authorized_keys
```

### 5. Set up systemd services (for Start/Stop/Restart)
Create `/etc/systemd/system/mc-survival.service` on each server:
```ini
[Unit]
Description=Minecraft Survival Server
After=network.target

[Service]
User=minecraft
WorkingDirectory=/opt/minecraft/survival
ExecStart=/usr/bin/java -Xmx4G -Xms1G -jar server.jar nogui
ExecStop=/usr/bin/screen -S mc-survival -X stuff "stop\r"
Restart=on-failure

[Install]
WantedBy=multi-user.target
```
```bash
sudo systemctl daemon-reload
sudo systemctl enable mc-survival
```

### 6. Secure the panel
```bash
# Restrict the panel to your IP with Apache:
<Directory /var/www/html/panel>
    Require ip YOUR.IP.ADDRESS.HERE
</Directory>

# Or use HTTPS with Let's Encrypt:
sudo certbot --apache -d panel.yourdomain.com
```

---

## Optional: MongoDB support
```bash
sudo pecl install mongodb
echo "extension=mongodb.so" >> /etc/php/8.1/apache2/php.ini
cd /var/www/html/panel
composer require mongodb/mongodb
sudo systemctl restart apache2
```

---

## File Structure
```
panel/
├── index.php          ← Main dashboard (auth + full SPA UI)
├── config.php         ← ★ EDIT THIS — your server & DB config
├── api/
│   ├── status.php     ← RCON status, player count, TPS
│   ├── terminal.php   ← SSH shell (session-based polling)
│   ├── files.php      ← SFTP file manager
│   └── database.php   ← MySQL / SQLite / MongoDB query runner
└── README.md
```

---

## Troubleshooting

| Issue | Fix |
|-------|-----|
| "ssh2 extension not installed" | `pecl install ssh2` + restart PHP |
| "SSH connection failed" | Check firewall, test `ssh minecraft@server` from panel server |
| "RCON connection failed" | Check `enable-rcon=true` in server.properties, check RCON password |
| Terminal shows no output | Check named pipe permissions in `/tmp/mc_panel/` |
| MongoDB not working | Install `pecl install mongodb` + `composer require mongodb/mongodb` |

---

## Security Notes

- **Change `DASHBOARD_PASSWORD`** in config.php immediately
- **IP-restrict** the panel — it has full shell access to your servers
- **Never expose** this panel to the public internet without HTTPS + auth
- Consider adding a second auth layer (HTTP Basic Auth via Apache/nginx)
