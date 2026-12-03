FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev libpq-dev \
    && docker-php-ext-install -j"$(nproc)" curl pdo_pgsql \
    && a2enmod rewrite \
    # ── FIX: Remove conflicting MPMs and force mpm_prefork ──
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork \
    # ────────────────────────────────────────────────────────
    && printf '%s\n' \
        '<Directory /var/www/html>' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        > /etc/apache2/conf-available/weeb-ify.conf \
    && a2enconf weeb-ify \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY composer.json ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts

COPY . .

EXPOSE 8080

# ... your existing Dockerfile content ...

# Override the default CMD to fix MPM conflicts at runtime
CMD ["bash", "-lc", "\
  set -eux; \
  a2dismod mpm_event mpm_worker || true; \
  rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* || true; \
  a2enmod mpm_prefork; \
  apache2ctl -t; \
  exec apache2-foreground \
"]