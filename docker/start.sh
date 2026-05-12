#!/bin/bash
set -euo pipefail

DB_NAME="${DB_NAME:-sistema}"
DB_PASSWORD="${DB_PASSWORD:-render_demo}"
DB_USER="${DB_USER:-root}"
START_EMBEDDED_DB="${START_EMBEDDED_DB:-1}"

if [ "${START_EMBEDDED_DB}" = "1" ]; then
    if [ ! -d /var/lib/mysql/mysql ]; then
        mariadb-install-db --user=mysql --basedir=/usr --datadir=/var/lib/mysql
        service mariadb start
        mariadb -uroot <<-EOSQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\`;
ALTER USER 'root'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
FLUSH PRIVILEGES;
EOSQL
        service mariadb stop
    fi

    service mariadb start

    for _ in $(seq 1 60); do
        if mariadb-admin ping -uroot -p"${DB_PASSWORD}" --silent 2>/dev/null; then
            break
        fi
        sleep 1
    done

    mariadb -uroot -p"${DB_PASSWORD}" -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\`;" 2>/dev/null || true

    DB_HOST="127.0.0.1"
    DB_USER="root"
else
    DB_HOST="${DB_HOST:-localhost}"
    DB_USER="${DB_USER:-root}"
    DB_PASSWORD="${DB_PASSWORD:-}"
    DB_NAME="${DB_NAME:-sistema}"
fi

cat > /etc/apache2/conf-available/mx-demo-env.conf <<EOF
SetEnv DB_HOST ${DB_HOST}
SetEnv DB_USER ${DB_USER}
SetEnv DB_PASSWORD ${DB_PASSWORD}
SetEnv DB_NAME ${DB_NAME}
EOF
a2enconf mx-demo-env >/dev/null

APACHE_PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${APACHE_PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${APACHE_PORT}>/" /etc/apache2/sites-enabled/000-default.conf

exec apache2-foreground
