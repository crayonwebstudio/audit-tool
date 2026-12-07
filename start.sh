#!/bin/bash
# Audit tool start script for Coolify + Nixpacks.
# Nixpacks renders nginx.conf from a template at container start. Coolify
# auto-sets NIXPACKS_PHP_FALLBACK_PATH=/index.php, and together with
# IS_LARAVEL=yes the template renders two identical `location /` blocks,
# which makes nginx fail with "duplicate location" and the container exit.
# Unset the fallback variable for the render step only, so only the Laravel
# block is emitted. Then run php-fpm and nginx exactly as Nixpacks would.
set -e
# nginx logs to /var/log/nginx/error.log before the config is read, so the
# directory must exist or nginx fails at startup.
mkdir -p /var/log/nginx
# Laravel needs these storage directories to exist (sessions, compiled
# views, cache, logs), even when the repo only carries .gitignore files.
mkdir -p /app/storage/framework/sessions /app/storage/framework/views /app/storage/framework/cache /app/storage/logs
env -u NIXPACKS_PHP_FALLBACK_PATH node /assets/scripts/prestart.mjs /assets/nginx.template.conf /nginx.conf
php-fpm -y /assets/php-fpm.conf &
exec nginx -c /nginx.conf
