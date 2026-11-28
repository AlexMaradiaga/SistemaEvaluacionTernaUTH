#!/bin/sh
set -eu

: "${PORT:=10000}"
case "$PORT" in
    *[!0-9]* | '') echo "PORT debe ser numérico." >&2; exit 1 ;;
esac

: "${APP_KEY:?Define APP_KEY en las variables del servicio.}"
if [ "${DB_CONNECTION:-}" = "libsql" ]; then
    : "${TURSO_DATABASE_URL:?Define TURSO_DATABASE_URL en las variables del servicio.}"
    : "${TURSO_AUTH_TOKEN:?Define TURSO_AUTH_TOKEN en las variables del servicio.}"
fi

sed -i -E "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i -E "s/^<VirtualHost \*:80>$/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
