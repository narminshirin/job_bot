#!/bin/sh
set -e

cd /var/www/html

# .env yoxdursa nümunədən kopyala
if [ ! -f .env ]; then
    cp .env.example .env
fi

# APP_KEY yoxdursa yarat
if ! grep -q "^APP_KEY=.\+" .env; then
    php artisan key:generate --force
fi

# SQLite faylı yoxdursa yarat
if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    chown www-data:www-data database/database.sqlite
fi

# Migrasiyanları işlət
php artisan migrate --force

# Cache
php artisan config:cache
php artisan route:cache

# Supervisor log qovluğu
mkdir -p /var/log/supervisor

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
