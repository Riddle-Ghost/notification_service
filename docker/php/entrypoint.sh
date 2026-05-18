#!/usr/bin/env sh
set -eu

cd /var/www/html

LOCK_DIR="storage/framework/docker-setup.lock"

log() {
    printf '%s\n' "[entrypoint] $*"
}

wait_for_setup_lock() {
    while ! mkdir "$LOCK_DIR" 2>/dev/null; do
        log "Another container is preparing the application, waiting..."
        sleep 2
    done

    trap 'rm -rf "$LOCK_DIR"' EXIT INT TERM
}

prepare_laravel() {
    mkdir -p storage/framework bootstrap/cache

    wait_for_setup_lock

    if [ ! -d vendor ]; then
        log "Installing Composer dependencies..."
        composer install --no-interaction --prefer-dist --optimize-autoloader
    fi

    if [ ! -f .env ]; then
        log "Creating .env from .env.example..."
        cp .env.example .env
    fi

    if ! grep -q '^APP_KEY=base64:' .env; then
        log "Generating application key..."
        php artisan key:generate --force
    fi

    log "Running database migrations..."
    php artisan migrate --force

    log "Application is ready."
}

prepare_laravel

exec "$@"
