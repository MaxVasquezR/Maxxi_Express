#!/bin/bash
set -euo pipefail

DB_NAME="${DB_NAME:-sistema}"
DB_PASSWORD="${DB_PASSWORD:-maxxi_prod}"
DB_USER="${DB_USER:-maxxi}"
START_EMBEDDED_DB="${START_EMBEDDED_DB:-1}"
APP_ENV="${APP_ENV:-production}"
MX_SEED_DEMO_DATA="${MX_SEED_DEMO_DATA:-0}"
APP_PUBLIC_URL="${APP_PUBLIC_URL:-${RENDER_EXTERNAL_URL:-}}"

esc_sql() {
    printf '%s' "$1" | sed "s/'/''/g"
}

provision_db() {
    mariadb -uroot <<-EOSQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '$(esc_sql "${DB_PASSWORD}")';
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '$(esc_sql "${DB_PASSWORD}")';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '$(esc_sql "${DB_PASSWORD}")';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '$(esc_sql "${DB_PASSWORD}")';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
EOSQL
}

if [ "${START_EMBEDDED_DB}" = "1" ]; then
    mkdir -p /var/lib/mysql
    chown -R mysql:mysql /var/lib/mysql || true

    if [ ! -d /var/lib/mysql/mysql ]; then
        mariadb-install-db --user=mysql --basedir=/usr --datadir=/var/lib/mysql
        service mariadb start
        provision_db
        service mariadb stop
    fi

    service mariadb start

    for _ in $(seq 1 60); do
        if mariadb-admin ping --silent 2>/dev/null; then
            break
        fi
        sleep 1
    done

    provision_db
    DB_HOST="127.0.0.1"
else
    DB_HOST="${DB_HOST:-localhost}"
fi

cat > /etc/apache2/conf-available/mx-prod-env.conf <<EOF
SetEnv DB_HOST ${DB_HOST}
SetEnv DB_USER ${DB_USER}
SetEnv DB_PASSWORD ${DB_PASSWORD}
SetEnv DB_NAME ${DB_NAME}
SetEnv APP_ENV ${APP_ENV}
SetEnv MX_SEED_DEMO_DATA ${MX_SEED_DEMO_DATA}
SetEnv APP_PUBLIC_URL ${APP_PUBLIC_URL}
SetEnv MP_ACCESS_TOKEN ${MP_ACCESS_TOKEN:-}
SetEnv MP_PUBLIC_KEY ${MP_PUBLIC_KEY:-}
SetEnv MX_ADMIN_PASSWORD ${MX_ADMIN_PASSWORD:-}
SetEnv MX_CAJA_PASSWORD ${MX_CAJA_PASSWORD:-}
EOF
a2enconf mx-prod-env >/dev/null

APACHE_PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${APACHE_PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${APACHE_PORT}>/" /etc/apache2/sites-enabled/000-default.conf

exec apache2-foreground
