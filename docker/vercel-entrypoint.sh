#!/bin/sh
set -eu

port="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \\*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p "$VIEW_COMPILED_PATH"
chown www-data:www-data "$VIEW_COMPILED_PATH"

exec apache2-foreground
