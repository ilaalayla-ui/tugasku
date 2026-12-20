FROM php:8.2-apache
WORKDIR /var/www/html
COPY . /var/www/html/
RUN mkdir -p /var/www/html/data && chown -R www-data:www-data /var/www/html/data
RUN printf '#!/bin/sh\nmkdir -p /app/config\nif [ -f /etc/secrets/config-rahasia.json ]; then\n  cp /etc/secrets/config-rahasia.json /app/config/config-rahasia.json\n  chown www-data:www-data /app/config/config-rahasia.json\n  chmod 640 /app/config/config-rahasia.json\nfi\nexec apache2-foreground\n' > /start.sh && chmod +x /start.sh
EXPOSE 80
CMD ["/start.sh"]
