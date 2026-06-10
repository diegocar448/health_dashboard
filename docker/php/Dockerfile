# =============================================================================
# Imagem do backend (PHP-FPM) — Health Dashboard MVP
# -----------------------------------------------------------------------------
# Usamos PHP 8.4 (Laravel 13 exige >= 8.3) na variante Alpine por ser enxuta.
# A imagem instala apenas as extensões necessárias para Laravel + PostgreSQL.
# Princípio aplicado: imagem mínima e reprodutível (infra como código).
# =============================================================================
FROM php:8.4-fpm-alpine AS base

# ---------------------------------------------------------------------------
# Dependências de sistema.
#   - postgresql-dev: headers para compilar a extensão pdo_pgsql
#   - $PHPIZE_DEPS:   toolchain de build temporário (removido ao final)
# ---------------------------------------------------------------------------
RUN apk add --no-cache \
        bash \
        git \
        icu-dev \
        libzip-dev \
        postgresql-dev \
        sqlite-dev \
        oniguruma-dev \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    # Extensões PHP exigidas pelo Laravel e pelo nosso domínio.
    # -j acelera a compilação (em especial o JIT do opcache). Os drivers pdo_*
    # puxam o pdo base automaticamente como dependência.
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql \
        pgsql \
        pdo_sqlite \
        bcmath \
        intl \
        zip \
        opcache \
        pcntl \
    && apk del .build-deps

# ---------------------------------------------------------------------------
# Composer: copiado a partir da imagem oficial (sempre na última 2.x).
# ---------------------------------------------------------------------------
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ---------------------------------------------------------------------------
# Configuração de produção do PHP (opcache + limites sensatos).
# ---------------------------------------------------------------------------
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Diretório de trabalho onde o código Laravel será montado/copiado.
WORKDIR /var/www/html

# Entrypoint: espera o banco, prepara a app e sobe o php-fpm.
COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

# php-fpm escuta na porta 9000 (porta interna; o nginx faz o proxy).
EXPOSE 9000

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm", "--nodaemonize"]
