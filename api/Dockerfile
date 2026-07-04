FROM php:8.5-apache

# Instala bibliotecas do sistema e extensões PHP
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo pdo_mysql mysqli zip gd

# Copia o Composer da imagem oficial — evita instalar manualmente
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Ativa mod_rewrite (necessário para o roteamento do Slim 4)
RUN a2enmod rewrite

# Adiciona config do Apache para permitir .htaccess na pasta pública
COPY apache.conf /etc/apache2/conf-available/app.conf
RUN a2enconf app

# Webroot = /var/www/html. O composer.json fica DENTRO de src (vai para html),
# mas o vendor é gerado em /var/www/vendor (config "vendor-dir": "../vendor"),
# fora do webroot — assim o volume mount de ./api/src não apaga o vendor.
WORKDIR /var/www/html

# Copia o código-fonte (inclui composer.json) e instala as dependências.
# O src precisa estar presente ANTES do install para o autoloader otimizado
# conseguir escanear as classes (classmap).
COPY ./src ./
RUN composer install --no-interaction --no-progress --optimize-autoloader

# Ajusta permissões
RUN chown -R www-data:www-data /var/www/html /var/www/vendor
