# StudyQuest - imagem da aplicação (PHP 8.2 + Apache)
FROM php:8.2-apache

# Extensão para falar com MySQL/MariaDB (mbstring, curl e session já vêm na imagem oficial)
RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Habilita os .htaccess do projeto (bloqueiam includes/, config/, bin/, tests/ e .sql)
COPY docker/apache-app.conf /etc/apache2/conf-available/studyquest.conf
RUN a2enconf studyquest

WORKDIR /var/www/html
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
