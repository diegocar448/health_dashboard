#!/usr/bin/env bash
# Roda a suíte de testes do backend (PHPUnit) dentro do container.
set -euo pipefail
cd "$(dirname "$0")/../.."
echo "▶ Executando testes…"
docker compose exec -T app php vendor/bin/phpunit "$@"
