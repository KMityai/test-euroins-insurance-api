FROM php:8.4.15-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libicu-dev \
    libzip-dev \
    && docker-php-ext-install -j$(nproc) intl zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Жестко фиксируем версию Composer
COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer

WORKDIR /app

EXPOSE 8000
