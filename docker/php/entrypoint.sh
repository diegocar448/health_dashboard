#!/usr/bin/env bash
# =============================================================================
# Entrypoint do container do backend.
# Garante que a aplicação esteja pronta antes de servir requisições:
#   1. Instala dependências (caso o volume não as tenha).
#   2. Aguarda o banco de dados aceitar conexões.
#   3. Gera a APP_KEY se ainda não existir.
#   4. Executa migrations e (opcionalmente) seeders.
#   5. Aquece os caches de configuração/rotas.
# Idempotente: pode rodar a cada "docker compose up" sem efeitos colaterais.
# =============================================================================
set -euo pipefail

cd /var/www/html

echo "[entrypoint] Iniciando preparação da aplicação..."

# --- 1. Dependências -------------------------------------------------------
if [ ! -d "vendor" ]; then
    echo "[entrypoint] vendor/ ausente — rodando composer install..."
    composer install --no-interaction --prefer-dist --no-progress
fi

# Garante permissões de escrita nas pastas que o Laravel precisa.
# Como o código é montado via bind mount (dono = usuário do host), damos a
# posse ao usuário do php-fpm (www-data) para que ele consiga compilar views,
# escrever logs e cache. Roda como root (entrypoint), então o chown funciona.
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache || true

# --- 2. Aguarda o banco ----------------------------------------------------
echo "[entrypoint] Aguardando PostgreSQL em ${DB_HOST:-db}:${DB_PORT:-5432}..."
until php -r '
    $h=getenv("DB_HOST")?:"db"; $p=getenv("DB_PORT")?:"5432";
    exit(@fsockopen($h,(int)$p) ? 0 : 1);
'; do
    sleep 2
    echo "[entrypoint] ...banco ainda indisponível, aguardando."
done
echo "[entrypoint] Banco disponível."

# --- 3. APP_KEY ------------------------------------------------------------
# Gera a chave somente se ela não estiver definida no ambiente/.env.
if ! grep -q "^APP_KEY=base64" .env 2>/dev/null && [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] Gerando APP_KEY..."
    php artisan key:generate --force
fi

# --- 4. Migrations ---------------------------------------------------------
echo "[entrypoint] Executando migrations..."
php artisan migrate --force

# --- 5. Caches (performance) -----------------------------------------------
# Em desenvolvimento mantemos caches limpos para refletir mudanças no código.
php artisan config:clear
php artisan route:clear

echo "[entrypoint] Pronto. Subindo: $*"
exec "$@"
