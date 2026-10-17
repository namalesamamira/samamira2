FROM php:8.4-apache-bookworm
LABEL maintainer="namalesamamira"
# Match the host UID/GID used by docker-compose's "user:" override so the
# shell resolves a real username instead of showing "I have no name!".
RUN usermod -u 1000 www-data && groupmod -g 1000 www-data
RUN apt-get update && apt-get install -y zlib1g-dev libicu-dev libc-client-dev git zip cron \
    && apt-get install -y g++ nano libonig-dev libkrb5-dev libssl-dev iputils-ping openssl \
    && pecl install -D 'with-kerberos="yes" with-imap-ssl="yes"' imap-1.0.3 \
    && docker-php-ext-enable imap \
    && docker-php-ext-install pdo pdo_mysql mysqli mbstring \
    && docker-php-ext-configure intl \
    && docker-php-ext-install intl \
    && docker-php-ext-enable intl \
    && apt-get install -y libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
    && docker-php-ext-install -j$(nproc) iconv \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd \
    && a2enmod rewrite
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug
RUN rm -r /var/lib/apt/lists/*
RUN curl --silent --show-error https://getcomposer.org/installer | php
# php composer-setup.php #this is the official install process for composer, the old method still works
# php -r "unlink('composer-setup.php');"
RUN mv composer.phar /usr/local/bin/composer

# xdebug
# && docker-php-ext-enable xdebug
