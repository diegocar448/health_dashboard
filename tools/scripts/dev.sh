#!/usr/bin/env bash
# Sobe toda a stack do backend (db + app + nginx) na porta 9000.
set -euo pipefail
cd "$(dirname "$0")/../.."   # raiz do projeto
echo "▶ Subindo a stack (http://localhost:9000)…"
docker compose up --build
