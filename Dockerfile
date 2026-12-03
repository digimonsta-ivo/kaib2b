# Image untuk deploy ke Railway (atau hosting Docker lain).
# PHP CLI + ekstensi pdo_mysql; aplikasi disajikan oleh server bawaan PHP (lihat docker/start.sh).
FROM php:8.5-cli

RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf "upload_max_filesize=4M\npost_max_size=8M\nexpose_php=Off\n" > "$PHP_INI_DIR/conf.d/app.ini"

WORKDIR /app
COPY . /app

RUN mkdir -p storage/logs storage/cache storage/uploads/proofs \
    && chmod +x docker/start.sh

ENV APP_DEBUG=false \
    APP_TIMEZONE=Asia/Jakarta \
    PHP_CLI_SERVER_WORKERS=4

EXPOSE 8080
CMD ["docker/start.sh"]
