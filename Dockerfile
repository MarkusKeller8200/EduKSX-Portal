# EduKSX-Portal: Image für den Betrieb
# Composer und Node bauen Abhängigkeiten und Oberfläche; Laufzeit ist PHP 8.5 mit Apache.
# Basis-Images fest per Digest: Dependabot («docker») schlägt neue Stände als Pull Request vor.
FROM composer:2@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e AS composer
FROM node:26-trixie-slim@sha256:a74d637856659a6f5bb7e8e815a0c9c0be1901711ae0d0279c1e8a53e8d0c27e AS node

# ---------- Build ----------
FROM php:8.6-cli@sha256:a0db6ef9e38b73a8f87ea30c1797bbb7425f4213488c98d43a25d989916b0a50 AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app

# pdo_pgsql gibt es erst in der Laufzeit-Stufe
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist \
    --ignore-platform-req=ext-pdo_pgsql

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
        --ignore-platform-req=ext-pdo_pgsql \
    && npm run build \
    && rm -rf node_modules tests

# ---------- Laufzeit ----------
FROM php:8.6-apache@sha256:e3165d36189834070b41574d388dbd831cc5ecfefe0e925e2bcc49dfdf42fca5 AS app

# pdo_pgsql: PostgreSQL.
# Die Kopfzeilen zur Sicherheit setzt eduksx/core für jede
# Antwort der Anwendung; Apache ergänzt sie nur dort, wo sie fehlen (statische Dateien, Fehler), und HSTS über HTTPS.
# Zugriffe ohne IP-Adresse, Suchbegriffe und Herkunft; Links zum Setzen des Passworts gar nicht.
# «alias» ist aus: Debian legt damit /icons/ auf eigene Bilder, das Portal braucht den Pfad für die App.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_pgsql \
    && a2enmod rewrite headers \
    && a2dismod -f alias \
    && sed -ri -e 's!/var/www/html!/var/www/html/public!g' \
        -e 's#^(\s*)CustomLog .*#\1CustomLog ${APACHE_LOG_DIR}/access.log portal env=!ohne_protokoll#' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        'ServerName localhost' \
        'LogFormat "%{%Y-%m-%dT%H:%M:%S%z}t %m %<U %>s %B %D" portal' \
        'SetEnvIf Request_URI "^/(passwort-setzen|up)" ohne_protokoll' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        '<Directory /var/www/html/public>' \
        '    AllowOverride All' \
        '</Directory>' \
        'Header onsuccess unset X-Content-Type-Options' \
        'Header always set X-Content-Type-Options "nosniff"' \
        'Header onsuccess unset Strict-Transport-Security' \
        'Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains" "expr=%{req:X-Forwarded-Proto} =~ /^https$/ || %{HTTPS} =~ /^on$/"' \
        > /etc/apache2/conf-enabled/zz-portal.conf \
    && apache2ctl -t \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php=Off' \
        'upload_max_filesize=11M' \
        'post_max_size=12M' \
        'memory_limit=256M' \
        'opcache.enable=1' \
        'opcache.validate_timestamps=0' \
        > "$PHP_INI_DIR/conf.d/portal.ini"

WORKDIR /var/www/html
COPY --from=build --chown=www-data:www-data /app /var/www/html
COPY docker/entrypoint.sh /usr/local/bin/portal-entrypoint
RUN chmod +x /usr/local/bin/portal-entrypoint

# Stand des Images; ohne APP_STUFE zeigt die Anwendung «dev»
ARG PORTAL_BUILD=""
ARG PORTAL_BUILD_DATE=""
ARG PORTAL_BUILD_DESCRIBE=""
ARG APP_VERSION=""
ARG APP_STUFE=""
ARG APP_COMMIT=""
ENV PORTAL_BUILD=$PORTAL_BUILD \
    PORTAL_BUILD_DATE=$PORTAL_BUILD_DATE \
    PORTAL_BUILD_DESCRIBE=$PORTAL_BUILD_DESCRIBE \
    APP_VERSION=$APP_VERSION \
    APP_STUFE=$APP_STUFE \
    APP_COMMIT=$APP_COMMIT \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    DB_CONNECTION=pgsql

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1/up") === false ? 1 : 0);'

ENTRYPOINT ["portal-entrypoint"]
CMD ["apache2-foreground"]
