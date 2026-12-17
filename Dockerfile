# Single Dockerfile for both dev and prod. The Laravel API (backend/) and the Vite/React
# SPA (frontend/) run as one instance in both cases:
#   - `dev` target: one container running Apache/PHP, the Vite dev server, the queue
#     worker and the scheduler together under supervisord (docker/supervisord.dev.conf).
#     backend/ and frontend/ are bind-mounted by docker-compose.yml for hot reload.
#   - `runner` target: the production image. Apache/PHP serves the API and the built SPA
#     from one origin (docker/production.htaccess), and supervisord also runs the queue
#     worker and scheduler (docker/supervisord.prod.conf). Node is only used at build
#     time, in the `frontend-build` stage.

FROM php:8.5-apache AS php-base

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libzip-dev \
        libicu-dev \
        libxml2-dev \
        supervisor \
        git \
        unzip \
        curl \
    && docker-php-ext-install pdo_pgsql pgsql zip intl bcmath pcntl \
    && a2enmod rewrite headers deflate \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/apache-laravel.conf /etc/apache2/sites-available/000-default.conf
COPY docker/apache-compression.conf /etc/apache2/conf-enabled/compression.conf
RUN echo "ServerName localhost" > /etc/apache2/conf-enabled/servername.conf

ENV COMPOSER_ALLOW_SUPERUSER=1
# Laravel logs to stderr in both dev and prod so they show up in `docker logs`. Not
# stdout: under mod_php, php://stdout is the HTTP response body. A real environment
# variable wins over backend/.env, so set LOG_CHANNEL on the container to change it.
ENV LOG_CHANNEL=stderr
WORKDIR /var/www/html

# ---------------------------------------------------------------------------
# Development
# ---------------------------------------------------------------------------
FROM php-base AS dev

ENV APP_ENV=local

# Node from the official image; both images are Debian-based, so the binaries match.
COPY --from=node:22-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

COPY docker/supervisord.dev.conf /etc/supervisor/conf.d/app.conf
COPY docker/dev-entrypoint.sh /usr/local/bin/dev-entrypoint.sh
RUN chmod +x /usr/local/bin/dev-entrypoint.sh

# Dependencies are installed at container start (dev-entrypoint.sh), once the source is
# mounted, so lock file changes on the host are picked up without a rebuild.
EXPOSE 5174

ENTRYPOINT ["dev-entrypoint.sh"]
CMD ["supervisord", "-n", "-c", "/etc/supervisor/conf.d/app.conf"]

# ---------------------------------------------------------------------------
# Frontend build (production only). Pinned to the build platform: the output is static
# JS/CSS, so there's no reason to run it under emulation for multi-arch builds.
# ---------------------------------------------------------------------------
FROM --platform=$BUILDPLATFORM node:22-slim AS frontend-build
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json* ./
RUN npm ci
COPY frontend/ .
RUN npm run build

# ---------------------------------------------------------------------------
# Composer dependencies (production only). Also pinned to the build platform: vendor/
# is pure PHP, so it can be reused for every target architecture.
# ---------------------------------------------------------------------------
FROM --platform=$BUILDPLATFORM php-base AS composer-deps
COPY backend/ .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && composer clear-cache

# ---------------------------------------------------------------------------
# Production
# ---------------------------------------------------------------------------
FROM php-base AS runner

ENV APP_ENV=production
ENV APP_DEBUG=false

COPY backend/ .
COPY --from=composer-deps /var/www/html/vendor ./vendor
COPY --from=composer-deps /var/www/html/bootstrap/cache ./bootstrap/cache

# The built SPA sits next to Laravel's public/index.php; production.htaccess routes
# /api to Laravel and everything else to the SPA.
COPY --from=frontend-build /app/dist/. ./public/
COPY docker/production.htaccess ./public/.htaccess

COPY docker/supervisord.prod.conf /etc/supervisor/conf.d/app.conf
COPY docker/production-entrypoint.sh /usr/local/bin/production-entrypoint.sh
RUN chmod +x /usr/local/bin/production-entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://localhost/api/health || exit 1

ENTRYPOINT ["production-entrypoint.sh"]
CMD ["supervisord", "-n", "-c", "/etc/supervisor/conf.d/app.conf"]
