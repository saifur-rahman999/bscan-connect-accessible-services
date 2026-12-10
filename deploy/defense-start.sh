#!/bin/sh
set -eu
umask 077

if [ ! -s /defense/app-key ]; then
    php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;' > /defense/app-key.new
    mv /defense/app-key.new /defense/app-key
fi
APP_KEY=$(cat /defense/app-key)
export APP_KEY

php artisan migrate --force
php artisan defense:prepare
cd /app/public
exec php -S 0.0.0.0:8000 /app/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
