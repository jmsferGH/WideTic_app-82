FROM php:8.4.28-apache

ENV DEBIAN_FRONTEND=noninteractive

# Instala dependências do sistema e a biblioteca para o LDAP
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libicu-dev \
    libsodium-dev \
    libonig-dev \
    libldap2-dev \
    libjpeg-dev \
    libkrb5-dev \
    libxml2-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Configura as extensões que precisam de parâmetros específicos (GD e LDAP)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-configure pgsql -with-pgsql=/usr/local/pgsql \
    && docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/

# Instala as extensões PHP necessárias para o LimeSurvey + LDAP
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    pgsql \
    gd \
    zip \
    intl \
    sodium \
    opcache \
    mbstring \
    ldap \
    fileinfo 


# Ativa o mod_rewrite do Apache
RUN a2enmod rewrite

# Apply optimized production config baselines and inject mandatory LimeSurvey INI changes
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/short_open_tag = Off/short_open_tag = On/g' "$PHP_INI_DIR/php.ini" \
    && sed -i 's/memory_limit = 128M/memory_limit = 256M/g' "$PHP_INI_DIR/php.ini" \
    && sed -i 's/upload_max_filesize = 2M/upload_max_filesize = 32M/g' "$PHP_INI_DIR/php.ini" \
    && sed -i 's/post_max_size = 8M/post_max_size = 32M/g' "$PHP_INI_DIR/php.ini" \
    && sed -i 's/max_execution_time = 30/max_execution_time = 120/g' "$PHP_INI_DIR/php.ini"

# Set the proper directory ownership for security and server file manipulation
WORKDIR /var/www/html
RUN chown -R www-data:www-data /var/www/html

# Expose standard HTTP web server port
EXPOSE 80

# Run Apache in the foreground process loop
CMD ["apache2-foreground"]

# 1. Silencia o aviso AH00558 definindo o ServerName globalmente
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# 2. Permite que o Apache leia arquivos .htaccess para o LimeSurvey funcionar
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

