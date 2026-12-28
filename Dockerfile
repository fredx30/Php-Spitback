FROM php:8-apache

# The PHP image has no pecl since 8.6; PIE replaces it and also enables the extension.
# @alpha: no stable xdebug supports PHP 8.6 yet.
RUN --mount=type=bind,from=ghcr.io/php/pie:bin,source=/pie,target=/usr/local/bin/pie \
    apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && pie install 'xdebug/xdebug:*@alpha'
RUN echo "error_reporting = E_ALL" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini;
RUN echo "display_startup_errors = On" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini;
RUN echo "display_errors = On" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini;
# Off by default. To debug, run the container with XDEBUG_MODE=develop,debug, which overrides this.
RUN echo "xdebug.mode=off" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini;
RUN echo "xdebug.client_port=9003" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini
RUN echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini;
RUN echo "xdebug.start_with_request=yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini;

# mod_status would otherwise keep /server-status for itself.
RUN a2dismod -f status
COPY apache-site.conf /etc/apache2/sites-available/000-default.conf
# apache-site.conf opens the ports itself, so that HTTP and HTTPS can be switched off.
RUN a2enmod ssl && : > /etc/apache2/ports.conf
COPY --chmod=755 docker-entrypoint.sh /usr/local/bin/php-spitback-entrypoint
COPY ./ /var/www/html/

ENTRYPOINT ["php-spitback-entrypoint"]
# Setting ENTRYPOINT clears the base image's CMD.
CMD ["apache2-foreground"]

EXPOSE 80
EXPOSE 443
EXPOSE 9003

