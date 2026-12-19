#!/bin/sh
set -eu

APACHE_CONFDIR="${APACHE_CONFDIR:-/etc/apache2}"
APACHE_PORTS_FILE="${APACHE_CONFDIR}/ports.conf"
APACHE_VHOST_FILE="${APACHE_CONFDIR}/sites-available/000-default.conf"

log() {
    printf '[entrypoint] %s\n' "$*" >&2
}

fail() {
    printf '[entrypoint] ERROR: %s\n' "$*" >&2
    exit 1
}

configure_apache_port() {
    port="$1"

    [ -f "$APACHE_PORTS_FILE" ] || fail "Apache ports file not found: ${APACHE_PORTS_FILE}"
    [ -f "$APACHE_VHOST_FILE" ] || fail "Apache virtual host file not found: ${APACHE_VHOST_FILE}"

    sed -ri "s/^Listen[[:space:]]+[0-9]+([[:space:]]*)$/Listen ${port}\1/" "$APACHE_PORTS_FILE"
    sed -ri "s/^(<VirtualHost[[:space:]]+\*:)[0-9]+([[:space:]]*>)$/\1${port}\2/" "$APACHE_VHOST_FILE"

    grep -Eq "^Listen[[:space:]]+${port}[[:space:]]*$" "$APACHE_PORTS_FILE" \
        || fail "Failed to configure Apache Listen directive for port ${port}."
    grep -Eq "^<VirtualHost[[:space:]]+\*:${port}[[:space:]]*>$" "$APACHE_VHOST_FILE" \
        || fail "Failed to configure Apache VirtualHost for port ${port}."
}

if [ -z "${APP_KEY:-}" ]; then
    fail "APP_KEY must be set before starting the application."
fi

PORT="${PORT:-80}"
case "$PORT" in
    *[!0-9]*)
        fail "PORT must be a numeric TCP port."
        ;;
esac

if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    fail "PORT must be between 1 and 65535."
fi

configuration_problems=""

if [ "${DB_CONNECTION:-}" != "mysql" ]; then
    configuration_problems="${configuration_problems} DB_CONNECTION=mysql"
fi

if [ -z "${DB_URL:-}" ]; then
    [ -n "${DB_HOST:-}" ] || configuration_problems="${configuration_problems} DB_HOST"
    [ -n "${DB_PORT:-}" ] || configuration_problems="${configuration_problems} DB_PORT"
    [ -n "${DB_DATABASE:-}" ] || configuration_problems="${configuration_problems} DB_DATABASE"
    [ -n "${DB_USERNAME:-}" ] || configuration_problems="${configuration_problems} DB_USERNAME"
    [ -n "${DB_PASSWORD:-}" ] || configuration_problems="${configuration_problems} DB_PASSWORD"
fi

if [ -n "$configuration_problems" ]; then
    fail "Database configuration is incomplete or invalid. Set or verify:${configuration_problems}"
fi

configure_apache_port "$PORT"

log "Waiting for the MySQL database to become reachable."
php artisan db:wait

log "Running database migrations."
php artisan migrate --force --no-interaction

php artisan config:cache
php artisan route:cache
php artisan view:cache

log "Starting Apache on port ${PORT}."
exec apache2-foreground
