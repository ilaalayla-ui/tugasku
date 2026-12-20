FROM php:8.2-apache
RUN mkdir -p /app/config && ln -s /etc/secrets/config-rahasia.json /app/config/config-rahasia.json
WORKDIR /var/www/html
COPY . /var/www/html/
RUN mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data
EXPOSE 80
