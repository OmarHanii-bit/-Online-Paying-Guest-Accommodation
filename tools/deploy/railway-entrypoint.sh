#!/bin/sh
set -eu

port="${PORT:-8080}"
sed -ri "s/^Listen .*/Listen ${port}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf
mkdir -p /var/www/html/public/uploads
chown -R www-data:www-data /var/www/html/public/uploads

exec apache2-foreground
