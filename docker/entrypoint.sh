#!/bin/sh
set -e

APP_DIR="/var/www/html/4seasons-app"
if [ -f "$APP_DIR/composer.json" ] && [ ! -f "$APP_DIR/vendor/autoload.php" ]; then
    mkdir -p "$APP_DIR/vendor"
    chown -R www-data:www-data "$APP_DIR/vendor"
    echo "Instalando dependencias PHP en volumen nativo..."
    su -s /bin/sh www-data -c "cd '$APP_DIR' && composer install --no-interaction --optimize-autoloader"
fi

if [ -d "$APP_DIR/storage" ]; then
    mkdir -p "$APP_DIR/storage/app/public/evidencias" "$APP_DIR/bootstrap/cache"
    chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
    chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
    ln -sfn "$APP_DIR/storage/app/public" "$APP_DIR/public/storage"
fi

exec apache2-foreground
