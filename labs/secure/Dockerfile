FROM php:8.3-cli-alpine

RUN docker-php-ext-install pdo_mysql

WORKDIR /var/www/html

COPY index.php reset.php ./
RUN chmod -R a-w /var/www/html

USER nobody

EXPOSE 8080

CMD ["php", "-S", "0.0.0.0:8080", "-t", "/var/www/html"]
