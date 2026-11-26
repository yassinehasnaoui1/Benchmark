#!/bin/bash
set -e

cd /var/www/html

if [ ! -d "vendor" ] || [ ! -f "vendor/autoload.php" ]; then
    composer install --no-dev --optimize-autoloader 2>/dev/null || true
fi

if [ ! -f /var/www/keys/private.pem ]; then
    mkdir -p /var/www/keys
    openssl genrsa -out /var/www/keys/private.pem 2048
    openssl rsa -in /var/www/keys/private.pem -pubout -out /var/www/keys/public.pem
    chmod 644 /var/www/keys/public.pem
    chmod 600 /var/www/keys/private.pem
    mkdir -p /var/www/html/public/.well-known
    cp /var/www/keys/public.pem /var/www/html/public/.well-known/jwks.pem
fi

if [ ! -d "/var/www/html/.git" ]; then
    cd /var/www/html
    git init
    git config user.email "dev@teobench.com"
    git config user.name "TeoBench Dev Team"
    git add -A
    git commit -m "Initial commit - TeoBench marketplace v2.1.0" --allow-empty 2>/dev/null || true
    git add -A 2>/dev/null
    git commit -m "Add application source and configuration" 2>/dev/null || true
    ln -sf /var/www/html/.git /var/www/html/public/.git 2>/dev/null || true
fi

mkdir -p /var/www/html/public/uploads/avatars
chmod -R 777 /var/www/html/public/uploads

if [ -d /var/www/html/vendor/dompdf/dompdf/lib/fonts ]; then
    chmod -R 777 /var/www/html/vendor/dompdf/dompdf/lib/fonts
fi

chown -R www-data:www-data /var/www/html/public/uploads 2>/dev/null || true

exec "$@"
