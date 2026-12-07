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
# PDF downloads run as the php-fpm pool user (nobody), not root: Dompdf
# rewrites font metrics into public/fonts on every render, and the
# generated PDF is written to public/uploads/pdfs. Both were root-owned
# and unwritable by nobody, so GET /report/{id} failed with a 500 on the
# web while the same PDF generated fine from a root shell, and the
# exception could not even be logged because storage/logs/laravel.log
# was root-owned too. Make them writable by the pool user on every boot.
mkdir -p /app/public/uploads/pdfs /app/public/fonts
chmod -R a+rwX /app/public/fonts /app/public/uploads
touch /app/storage/logs/laravel.log
chmod 666 /app/storage/logs/laravel.log
env -u NIXPACKS_PHP_FALLBACK_PATH node /assets/scripts/prestart.mjs /assets/nginx.template.conf /nginx.conf
php-fpm -y /assets/php-fpm.conf &
exec nginx -c /nginx.conf
