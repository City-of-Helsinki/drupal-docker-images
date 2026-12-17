ARG PHP_VERSION=8.4
ARG TEST_TARGET=php
ARG ALPINE_VERSION=3.24

FROM php:${PHP_VERSION}-fpm-alpine${ALPINE_VERSION} AS base
ARG PHP_VERSION
ARG PHP_SHORT_VERSION

RUN set -eux; \
    apk update && apk upgrade && \
    apk add --no-cache git \
    curl \
    patch \
    rsync \
    bash \
    imagemagick-heic \
    mariadb-client \
    # This is required by MySQL 8 (caching_sha2_password plugin)
    mariadb-connector-c \
    grep \
    make \
    git \
    tar \
    openssl \
    nginx \
    bash \
    jq \
    tini

COPY --from=composer:latest /usr/bin/composer /usr/local/bin/
COPY --from=amazeeio/envplate:26.11.0 /usr/local/bin/ep /usr/local/bin/ep

# Install the PHP extensions that are not part of the official image.
# The official image already has curl, ctype, dom, fileinfo, iconv, mbstring,
# openssl, pdo, pdo_sqlite, phar, session, simplexml, sodium, tokenizer,
# xmlreader and xmlwriter compiled in.
# @see https://github.com/mlocati/docker-php-extension-installer
COPY --from=mlocati/php-extension-installer:2.13.4 /usr/bin/install-php-extensions /usr/local/bin/
RUN set -eux; \
    cp /etc/apk/world /tmp/world; \
    install-php-extensions \
    apcu \
    bcmath \
    gd \
    igbinary \
    imagick \
    opcache \
    pdo_mysql \
    redis \
    sockets \
    zip; \
    # install-php-extensions keeps a long list of runtime packages, such as
    # every ImageMagick format module and their libraries (Ghostscript,
    # librsvg, x265...). Keep only the libraries the extensions link against,
    # like the official image does, so we have the same ImageMagick formats as
    # the Alpine packages had.
    mv /tmp/world /etc/apk/world; \
    # Imagick finds no formats without the imagemagick package. It brings in
    # the JPEG and WebP modules, imagemagick-heic is installed above.
    apk add --no-cache imagemagick $( \
      scanelf --needed --nobanner --format '%n#p' --recursive /usr/local/lib/php/extensions \
      | tr ',' '\n' | sort -u | awk '{ print "so:" $1 }' \
    ); \
    # Use the production php.ini, like the Alpine packages did.
    cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    # The official image's pool overrides would replace ours: zz-docker.conf
    # turns off daemonize and docker.conf enables the access log.
    rm /usr/local/etc/php-fpm.d/docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf

# The official image sets PHP_VERSION to the full version (8.5.1). Keep the
# short version and PHP_INSTALL_VERSION that the Alpine based image had, since
# downstream scripts may use them.
ENV PHP_VERSION=${PHP_VERSION} PHP_INSTALL_VERSION=${PHP_SHORT_VERSION}

ENV AZURE_SQL_SSL_CA_PATH=/etc/ssl/certs/ca-certificates.crt

# Expose nginx
EXPOSE 8080

# Copy configuration files and scripts
COPY openshift/files/ /
# Copy /etc/profile.d shell scripts to bash equivalent as well.
COPY openshift/files/etc/profile.d/ /etc/bash

RUN chmod +x /entrypoints/* && \
  chmod +x /usr/local/bin/*

ENV PATH=${PATH}:/app/vendor/bin:/var/www/html/vendor/bin
ENV COMPOSER_HOME=/.composer
ENV ENV="/etc/profile"
# We use this to detect if we're running the command inside
# a container.
ENV CONTAINER_RUNNING=true

RUN \
  # Create private files folder
  mkdir -p /private_files && \
  chmod a+rwx /private_files && \
  # Create missing nginx folder.
  mkdir -p /run/nginx && \
  # COMPOSER_HOME permissions.
  mkdir -p $COMPOSER_HOME && \
  chmod -R a+rwx $COMPOSER_HOME && \
  # File permissions to code base
  mkdir -p /var/www/html && \
  chmod -R a+rwx /var/www/html && \
  # Correct permissions to nginx folders.
  chmod -R a+rwx /var/lib/nginx && \
  chmod -R a+rwx /var/log/nginx && \
  chmod -R a+rwx /etc/nginx/conf.d && \
  chmod -R a+rwx /etc/nginx/http.d

ENTRYPOINT ["/sbin/tini", "--"]

# Default command: Start up multiple services via entrypoint
CMD ["entrypoint"]

FROM base AS final-php

# The official image uses SIGQUIT (graceful php-fpm shutdown). We run nginx
# as the main process, so keep the default SIGTERM like before.
STOPSIGNAL SIGTERM

ENV TESTSUITE=openshift
# Set recommended PHP.ini settings
# see https://secure.php.net/manual/en/opcache.installation.php
# we set enable_file_override as files won't change while container is up.
RUN { \
  echo 'opcache.memory_consumption=512'; \
  echo 'opcache.interned_strings_buffer=64'; \
  echo 'opcache.max_accelerated_files=30000'; \
  echo 'opcache.enable_file_override=1'; \
  echo 'opcache.validate_timestamps=0'; \
} > $PHP_INI_DIR/conf.d/opcache-recommended.ini

RUN { \
  echo 'memory_limit=512M'; \
  echo 'upload_max_filesize=32M'; \
  echo 'post_max_size=32M'; \
  echo 'max_execution_time=180'; \
  echo 'realpath_cache_size=8M'; \
  echo 'apc.shm_size=64M'; \
  echo 'session.upload_progress.enabled=Off'; \
  echo 'expose_php=Off'; \
} > $PHP_INI_DIR/conf.d/php-overrides.ini

# Set igbinary as default apc serializer.
# install-php-extensions loads the extension itself.
RUN { \
  echo 'apc.serializer=igbinary'; \
} > $PHP_INI_DIR/conf.d/10_igbinary.ini

# Override default fpm pool conf to run nginx and php-fpm as same user.
COPY openshift/php-fpm-pool.conf /usr/local/etc/php-fpm.d/www.conf

FROM final-php AS drupal-web
RUN set -eux; \
    install-php-extensions pcov xdebug; \
    # Xdebug is toggled by /entrypoints/15-xdebug.sh, using our own ini file.
    rm "$PHP_INI_DIR/conf.d/docker-php-ext-xdebug.ini"

FROM drupal-web AS final-drupal-web
ENV DRUPAL_DB_NAME=drupal \
    DRUPAL_DB_USER=drupal \
    DRUPAL_DB_PASS=drupal \
    DRUPAL_DB_HOST=db \
    DRUPAL_DB_PORT=3306

# Run tests against SQLite in /dev/shm, which is much faster than MySQL.
ENV SIMPLETEST_DB="sqlite://localhost//dev/shm/simpletest.sqlite" \
 SIMPLETEST_BASE_URL=https://app \
 COMPOSER_HOME=/tmp/.composer \
 DRUSH_ALLOW_XDEBUG=1 \
 TESTSUITE=local

# Local development does not need one nginx worker per CPU core.
# @see openshift/files/entrypoints/99-nginx.sh
ENV NGINX_WORKER_PROCESSES=4

RUN apk add --no-cache \
  --repository=https://dl-cdn.alpinelinux.org/alpine/edge/community \
  github-cli \
  gnupg

# Compresses and extracts the build artifacts of CI jobs much faster than
# BusyBox gzip.
RUN apk add --no-cache zstd

COPY local/files/ /
RUN chmod +x /entrypoints/* \
    # Drush binary is needed in CI.
    /usr/local/bin/drush

# Remove OPCache optimizations since they hinder development.
RUN rm "$PHP_INI_DIR/conf.d/opcache-recommended.ini"

# Generate a self-signed cert for nginx. We use selenium+chromium to run
# Functional javascript tests and it forces all requests to use https now.
# We have a nginx config with a self-signed cert to proxy https requests
# to 8080 port.
# @see files/etc/nginx/http.d/ssl-proxy.conf
RUN openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -subj "/C=FI/ST=Uusimaa/L=Helsinki" \
  -keyout /etc/ssl/private/cert.key \
  -out /etc/ssl/certs/cert.crt

RUN chmod a+r /etc/ssl/certs/cert.crt \
    /etc/ssl/private/cert.key

ENV DEFAULT_USER=app \
    DEFAULT_USER_UID=1000

RUN \
    addgroup -S ${DEFAULT_USER} -g ${DEFAULT_USER_UID}; \
    adduser -D -S -G ${DEFAULT_USER} -u ${DEFAULT_USER_UID} -s /bin/bash ${DEFAULT_USER};

RUN \
   # Make sure the default user has permission to rename xdebug.ini file.
   chown ${DEFAULT_USER}:${DEFAULT_USER} "$PHP_INI_DIR/conf.d" -R

WORKDIR /app
USER ${DEFAULT_USER}

FROM final-${TEST_TARGET} AS test

COPY tests/ /tests
USER 0
WORKDIR /tests
# Make sure all envplate substitutions are executed before
# running tests.
RUN printenv && /entrypoints/20-prepare-nginx.sh && \
    composer install && \
    vendor/bin/phpunit --testsuite shared && \
    vendor/bin/phpunit --testsuite $TESTSUITE
