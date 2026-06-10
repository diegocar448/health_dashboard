#!/usr/bin/env bash
# Recria o banco do zero e popula os dados de demonstração.
set -euo pipefail
cd "$(dirname "$0")/../.."
echo "▶ Recriando o banco + seed de demonstração…"
docker compose exec -T app php artisan migrate:fresh --seed --force
echo "✓ Pronto. Login demo: demo@health.test / password"
