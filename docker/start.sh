#!/bin/sh
set -eu
PORT="${PORT:-3000}"
case "$PORT" in
  ''|*[!0-9]*) echo 'PORT inválida' >&2; exit 1 ;;
esac
if [ "$PORT" -lt 1024 ] || [ "$PORT" -gt 65535 ]; then echo 'PORT fora do intervalo' >&2; exit 1; fi
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-enabled/000-default.conf
exec apache2-foreground
