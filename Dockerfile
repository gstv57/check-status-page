FROM php:8.3-fpm-bookworm

ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/tmp/composer \
    NPM_CONFIG_UPDATE_NOTIFIER=false

RUN apt-get update && apt-get install -y --no-install-recommends \
    bash \
    ca-certificates \
    curl \
    git \
    libicu-dev \
    libpq-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-install intl opcache pcntl pdo_pgsql pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules

RUN groupadd --gid "${WWWGROUP}" laravel \
    && useradd --uid "${WWWUSER}" --gid "${WWWGROUP}" --create-home --shell /bin/bash laravel \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /var/www/html

COPY docker/php/entrypoint.sh /usr/local/bin/docker-entrypoint
COPY docker/php/init.sh /usr/local/bin/init-project
COPY docker/php/release.sh /usr/local/bin/release-project
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf

RUN chmod +x /usr/local/bin/docker-entrypoint /usr/local/bin/init-project /usr/local/bin/release-project

USER laravel

ENTRYPOINT ["docker-entrypoint"]
CMD ["php-fpm"]
