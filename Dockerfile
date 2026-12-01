FROM php:8.3-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libonig-dev \
    && docker-php-ext-install pdo_mysql bcmath mbstring intl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/* \
    && install -d -o www-data -g www-data -m 0750 /var/lib/wms/evidence
WORKDIR /var/www/wms
COPY infra/apache/docker.conf /etc/apache2/sites-available/000-default.conf
COPY app app
COPY core core
COPY docs/api_contract.yaml docs/runtime_api.json docs/
COPY routes routes
COPY public public
COPY scripts scripts
