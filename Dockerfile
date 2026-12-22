# syntax=docker/dockerfile:1

# Must match the PHP version used by CI and by composer.lock.
ARG PHP_VERSION=8.3
ARG NODE_VERSION=24

# --- Base: PHP-FPM + Nginx, listens on 8080 as www-data ---
FROM serversideup/php:${PHP_VERSION}-fpm-nginx AS base
USER root
# Debian security fixes published since the base image was built.
# Change this date to force a fresh upgrade when a scan reports a new CVE.
ARG SECURITY_REFRESH=2026-12-22
RUN echo "Security refresh: ${SECURITY_REFRESH}" \
    && apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get upgrade -y -o Dpkg::Options::=--force-confold \
    && rm -rf /var/lib/apt/lists/*
# Already in the image: opcache, pcntl, pdo_mysql, pdo_pgsql, redis, zip.
RUN install-php-extensions bcmath gd intl
WORKDIR /var/www/html

# --- PHP dependencies ---
FROM base AS vendor
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN mkdir -p bootstrap/cache storage/app/public storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer dump-autoload --no-dev --optimize --no-interaction

# --- Front-end assets (vendor is needed: Tailwind/Livewire/Ziggy may read it) ---
FROM node:${NODE_VERSION}-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /var/www/html ./
# VITE_* values are baked into the JS at build time. Never put secrets here.
ARG VITE_APP_NAME=CEMESSAF
RUN npm run build

# --- Final image: shared by app, queue and scheduler ---
FROM base AS production
COPY --from=vendor --chown=www-data:www-data /var/www/html ./
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
USER www-data