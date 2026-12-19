#!/usr/bin/env bash
# Deploy otomatis KampusTrack di VPS Tencent Cloud (Ubuntu/Debian + Nginx + PHP-FPM + MySQL)
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/kampustrack}"
DB_NAME="${DB_NAME:-kampustrack}"
DB_USER="${DB_USER:-kampustrack_user}"
DOMAIN="${DOMAIN:-_}"

echo "=== 1. Validasi Sintaks PHP ==="
find "$APP_DIR" -name "*.php" -print0 | xargs -0 -n1 php -l

echo "=== 2. Setup Database MySQL ==="
DB_LOCAL="$APP_DIR/config/db_local.php"
if [ ! -f "$DB_LOCAL" ]; then
    DB_PASS=$(openssl rand -hex 16)
    cat > "$DB_LOCAL" <<EOF
<?php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', '${DB_NAME}');
define('DB_USER', '${DB_USER}');
define('DB_PASS', '${DB_PASS}');
EOF
else
    DB_PASS=$(grep "DB_PASS" "$DB_LOCAL" | sed -E "s/.*'([^']+)'\);/\1/")
fi

sudo mysql -e "
CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
"
sudo mysql "${DB_NAME}" < "$APP_DIR/sql/kampustrack.sql"

echo "=== 3. Permission File ==="
sudo chown -R www-data:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} \;
find "$APP_DIR" -type f -exec chmod 644 {} \;
chmod 640 "$DB_LOCAL"

echo "=== 4. Konfigurasi Nginx ==="
PHP_SOCK=$(ls /run/php/php*-fpm.sock 2>/dev/null | sort -V | tail -n 1 || echo "/run/php/php8.3-fpm.sock")
sed "s|GANTI_DOMAIN_ATAU_IP_TENCENT|${DOMAIN}|g; s|/run/php/php8.3-fpm.sock|${PHP_SOCK}|g; s|/var/www/kampustrack|${APP_DIR}|g" \
    "$APP_DIR/deploy/tencent/nginx-kampustrack.conf" | sudo tee /etc/nginx/sites-available/kampustrack.conf > /dev/null

sudo ln -sf /etc/nginx/sites-available/kampustrack.conf /etc/nginx/sites-enabled/kampustrack.conf
sudo nginx -t
sudo systemctl reload nginx

echo "=== 5. Verifikasi ==="
curl -s -o /dev/null -w "GET /auth/login.php => HTTP %{http_code}\n" "http://127.0.0.1/auth/login.php"
echo "Selesai! Login default: OSHAN / OSHANTest0811"
