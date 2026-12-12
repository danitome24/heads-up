# syntax=docker/dockerfile:1

# --- base: PHP runtime with the extensions the app needs --------------------
FROM php:8.5.13-cli-trixie AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libicu-dev libzip-dev postgresql-client \
    && docker-php-ext-install pdo_pgsql pcntl intl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# --- dev: base + Node, code is bind-mounted at /app -------------------------
FROM base AS dev

COPY --from=node:24.24.0-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24.24.0-trixie-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ENV COMPOSER_HOME=/tmp/composer \
    npm_config_cache=/tmp/npm \
    PHP_CLI_SERVER_WORKERS=4

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENTRYPOINT ["entrypoint"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
