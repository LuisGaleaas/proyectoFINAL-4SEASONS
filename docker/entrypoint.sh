#!/bin/sh
set -e

APP_DIR="/var/www/html/4seasons-app"
if [ -f "$APP_DIR/composer.json" ] && [ ! -f "$APP_DIR/vendor/autoload.php" ]; then
    mkdir -p "$APP_DIR/vendor"
    chown -R www-data:www-data "$APP_DIR/vendor"
    echo "Instalando dependencias PHP en volumen nativo..."
    su -s /bin/sh www-data -c "cd '$APP_DIR' && composer install --no-interaction --optimize-autoloader"
fi

exec apache2-foreground
