#!/bin/sh
set -e

if [ "$DB_CONNECTION" = "sqlite" ]; then
    touch database/database.sqlite
    php artisan migrate:fresh --seed --force
    chown -R www-data:www-data database storage
fi

exec apache2-foreground