# php8.3の環境を使う
FROM php:8.3-cli
# MariaDBに接続するための機能を追加する
RUN docker-php-ext-install pdo_mysql