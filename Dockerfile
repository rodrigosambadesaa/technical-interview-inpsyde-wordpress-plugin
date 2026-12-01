FROM composer:2 AS dependencies
WORKDIR /app
COPY composer.json composer.lock ./
COPY src ./src
# No runtime third-party packages are required.
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM wordpress:php8.3-apache
COPY --from=dependencies /app/vendor /usr/src/wordpress/wp-content/plugins/assessment-directory/vendor
COPY src /usr/src/wordpress/wp-content/plugins/assessment-directory/src
COPY templates /usr/src/wordpress/wp-content/plugins/assessment-directory/templates
COPY assets /usr/src/wordpress/wp-content/plugins/assessment-directory/assets
COPY user-directory.php LICENSE /usr/src/wordpress/wp-content/plugins/assessment-directory/

COPY docker/assessment-hardening.conf /etc/apache2/conf-available/assessment-hardening.conf
COPY docker/assessment.ini /usr/local/etc/php/conf.d/zz-assessment.ini
RUN a2enconf assessment-hardening
