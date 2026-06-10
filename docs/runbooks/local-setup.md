# Runbook — Setup local

## Pré-requisitos
- Docker + Docker Compose
- Node.js 20+ e npm (para o app mobile)
- Uma chave de IA: **Gemini** (grátis, <https://aistudio.google.com/apikey>) ou
  **Anthropic** (pago, <https://console.anthropic.com/>)

## Subir o backend
```bash
# 1. configurar o provedor de IA em backend/.env
#    - Gemini (camada gratuita):
#        LLM_PROVIDER=gemini
#        GEMINI_API_KEY=AIza...
#    - Anthropic (pago):
#        LLM_PROVIDER=anthropic
#        ANTHROPIC_API_KEY=sk-ant-...
#    Após editar o .env, recrie o container (env_file só é lido na criação):
#        docker compose up -d --force-recreate app

# 2. subir tudo (db + app + nginx)
docker compose up --build

# 3. dados de demonstração (usuário demo + histórico)
docker compose exec app php artisan db:seed
```

> A IA usa **dados reais**: sem chave/saldo válidos, os endpoints de IA
> retornam erro (não caem no mock). Para rodar sem IA real, use
> `LLM_PROVIDER=mock` (é o que os testes usam).
API: <http://localhost:9000>  ·  Healthcheck: <http://localhost:9000/up>

Credenciais demo: `demo@health.test` / `password`.

## Subir o app mobile
```bash
cd mobile
npm install
cp .env.example .env
# ajuste EXPO_PUBLIC_API_URL conforme o destino:
#   - web/simulador iOS: http://localhost:9000/api
#   - emulador Android:  http://10.0.2.2:9000/api
#   - device físico:     http://SEU_IP_LAN:9000/api
npm start            # 'w' abre no navegador; QR code abre no Expo Go
```

## Rodar os testes
```bash
docker compose exec app php vendor/bin/phpunit
```

## Parar / limpar
```bash
docker compose down            # para os containers
docker compose down -v         # para e APAGA o volume do banco
```
