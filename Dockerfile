FROM yiisoftware/yii2-php:7.4-apache

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install --no-interaction --no-progress --prefer-dist

COPY . .

RUN mkdir -p assets/COTAHIST/ZIP && chmod -R 777 runtime web/assets assets
