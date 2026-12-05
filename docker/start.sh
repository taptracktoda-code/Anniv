#!/bin/sh
set -eu

export PORT="${PORT:-8080}"
case "$PORT" in
    ''|*[!0-9]*) echo "PORT must be numeric" >&2; exit 1 ;;
esac
printf 'Listen %s\n' "$PORT" > /etc/apache2/ports.conf

media_root="${ANNIVERSARY_MEDIA_ROOT:-/var/www/anniversary/storage/app/private/anniversary}"
mkdir -p "$media_root" storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chown www-data:www-data "$media_root" storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache

# The deployed container can have additional MPM links even after the image build check.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork
apache2ctl configtest
exec apache2-foreground
