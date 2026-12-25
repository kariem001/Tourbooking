#!/usr/bin/env bash
# Cài Tourbooking trên Ubuntu (Oracle Cloud). Chạy: sudo bash deploy/setup.sh
# Chạy lại được nhiều lần, không xoá dữ liệu đã có.
set -euo pipefail

log() { printf '[%s] %s\n' "$(date '+%H:%M:%S.%3N')" "$*"; }
[ "$(id -u)" -eq 0 ] || { echo "Hãy chạy bằng sudo."; exit 1; }
APP="$(cd "$(dirname "$0")/.." && pwd)"
case "$APP" in /home/*|/root/*) echo "Hãy clone vào /var/www/tourbooking rồi chạy lại."; exit 1;; esac

log "Cài Apache, PHP, MariaDB"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq apache2 libapache2-mod-php php-mysql php-mbstring mariadb-server openssl >/dev/null
systemctl enable --now mariadb apache2

LOCAL="$APP/config/config.local.php"
if [ ! -f "$LOCAL" ]; then
    log "Tạo tài khoản database riêng"
    DBPASS="$(openssl rand -hex 16)"
    mysql -e "CREATE USER IF NOT EXISTS 'tourbooking'@'localhost' IDENTIFIED BY '$DBPASS';
              ALTER USER 'tourbooking'@'localhost' IDENTIFIED BY '$DBPASS';
              GRANT SELECT, INSERT, UPDATE, DELETE ON tourbooking.* TO 'tourbooking'@'localhost';"
    cat > "$LOCAL" <<PHP
<?php
return [
    'db'  => ['host' => 'localhost', 'user' => 'tourbooking', 'pass' => '$DBPASS'],
    'app' => ['debug' => false, 'base_path' => ''],
];
PHP
fi
chown root:www-data "$LOCAL"; chmod 640 "$LOCAL"

if [ -z "$(mysql -N -e "SHOW DATABASES LIKE 'tourbooking'")" ]; then
    log "Nhập database"
    mysql < "$APP/database/schema.sql"
    mysql < "$APP/database/seed.sql"
    log "Đổi mật khẩu mẫu (mật khẩu trong README ai cũng đọc được)"
    for who in admin staff lan minh; do
        PASS="$(openssl rand -base64 12)"
        HASH="$(php -r 'echo password_hash($argv[1], PASSWORD_DEFAULT);' -- "$PASS")"
        mysql tourbooking -e "UPDATE users SET password_hash='$HASH' WHERE email='$who@tourbooking.example'"
        printf '    %s@tourbooking.example   %s\n' "$who" "$PASS"
    done
    echo "    >>> Chép lại ngay, mật khẩu chỉ hiện một lần."
fi

log "Cấp quyền ghi cho uploads và storage"
chown -R www-data:www-data "$APP/uploads" "$APP/storage"

log "Cấu hình Apache"
cat > /etc/apache2/sites-available/tourbooking.conf <<CONF
<VirtualHost *:80>
    DocumentRoot $APP
    <Directory $APP>
        AllowOverride All
        Require all granted
    </Directory>
    # không cho tải thư mục .git và các tệp ẩn
    <LocationMatch "/\.(?!well-known)">
        Require all denied
    </LocationMatch>
    ErrorLog \${APACHE_LOG_DIR}/tourbooking-error.log
    CustomLog \${APACHE_LOG_DIR}/tourbooking-access.log combined
</VirtualHost>
CONF
a2dissite -q 000-default >/dev/null || true
a2ensite -q tourbooking >/dev/null
systemctl restart apache2

log "Mở cổng 80 và 443 trên tường lửa của máy"
for port in 80 443; do
    iptables -C INPUT -p tcp --dport "$port" -j ACCEPT 2>/dev/null \
        || iptables -I INPUT -p tcp --dport "$port" -j ACCEPT 2>/dev/null \
        || log "Không chỉnh được iptables, hãy mở cổng $port bằng tay"
done
command -v netfilter-persistent >/dev/null && netfilter-persistent save >/dev/null 2>&1 || true

log "Xong. Mở http://<IP công khai của máy>/"
