# Runbook — Troubleshooting

| Sintoma | Causa provável | Solução |
| ------- | -------------- | ------- |
| App mobile: "Não foi possível conectar ao servidor" | `EXPO_PUBLIC_API_URL` errada (ex.: `localhost` num device físico) | Use o IP da máquina na LAN. Reinicie o `npm start` após editar o `.env`. |
| `GET /api/...` retorna 401 | Token ausente/expirado | Faça login novamente; confira o header `Authorization: Bearer`. |
| Respostas da IA "genéricas" / `provider: mock` | `LLM_PROVIDER=mock` (não há mais fallback automático) | Defina `LLM_PROVIDER=gemini` (ou `anthropic`) + a chave em `backend/.env` e **recrie** o container: `docker compose up -d --force-recreate app`. |
| IA: `HTTP 503 ... UNAVAILABLE / high demand` | Sobrecarga momentânea do modelo | Transitório — já há _retry_ automático com backoff. Se persistir, tente de novo em instantes ou troque `GEMINI_MODEL`. |
| Gemini: `HTTP 429 ... limit: 0` | O modelo escolhido não tem cota gratuita nessa conta | Troque `GEMINI_MODEL` (ex.: `gemini-2.5-flash` ou `gemini-2.5-flash-lite`) e recrie o `app`. |
| Gemini: "Resposta da IA sem JSON reconhecível" | Modelo 2.5 gastou os tokens em "thinking" | Mantenha `GEMINI_THINKING_BUDGET=0` (padrão) para desligar o thinking. |
| Anthropic: `HTTP 400 ... credit balance is too low` | Conta sem créditos | Compre créditos em <https://console.anthropic.com/> ou use `LLM_PROVIDER=gemini`. |
| `429 Too Many Requests` no login | Rate limit anti-brute-force | Aguarde 1 min (limite de 5/min no login). |
| Banco não conecta no boot | Banco ainda subindo | O entrypoint aguarda o Postgres; aguarde alguns segundos. Veja `docker compose logs db`. |
| Migrations não rodaram | Falha no boot do `app` | `docker compose exec app php artisan migrate --force` e veja `docker compose logs app`. |
| Build da imagem falha em `pdo_sqlite` | Faltam headers do SQLite | Já tratado no Dockerfile (`sqlite-dev`). Rebuild com `docker compose build --no-cache app`. |
| Porta 9000 ocupada | Outro serviço usando a porta | Ajuste o mapeamento `9000:80` no `docker-compose.yml`. |

## Logs úteis
```bash
docker compose logs -f app     # PHP/Laravel
docker compose logs -f web     # nginx
docker compose logs -f db      # postgres
docker compose exec app tail -f storage/logs/laravel.log
```
