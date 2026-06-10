# Referência da API

Base URL: `http://localhost:9000/api`
Autenticação: **Bearer token** (Laravel Sanctum) no header
`Authorization: Bearer <token>`. Respostas em JSON.

## Convenções
- Verbos HTTP semânticos; status adequados (`200`, `201`, `401`, `404`, `422`, `429`).
- Erros de validação: `422` com `{ "message": ..., "errors": { campo: [..] } }`.
- Não autenticado: `401`. Recurso de outro usuário: `404` (anti-IDOR).

---

## Autenticação

### `POST /register`
```json
// body
{ "name": "Ana", "email": "ana@ex.com", "password": "segredo123", "password_confirmation": "segredo123" }
// 201
{ "message": "...", "data": { "user": { "id": 1, "name": "Ana", "email": "ana@ex.com" }, "token": "1|abc..." } }
```

### `POST /login`
```json
// body
{ "email": "demo@health.test", "password": "password" }
// 200 → idem register (user + token).  Credenciais inválidas → 422.
```
Rate limit: **5 req/min** (anti-brute-force).

### `POST /logout`  _(auth)_
Revoga o token atual. `200 { "message": "Logout realizado." }`.

### `GET /me`  _(auth)_
`200 { "data": { "id", "name", "email" } }`.

---

## Leituras de saúde  _(auth)_

### `POST /readings`
Registra biomarcadores e dispara a interpretação por IA.
```json
// body
{ "sleep_hours": 7.5, "glucose_mg_dl": 95, "hrv_ms": 55 }
// 201
{
  "data": {
    "id": 12,
    "biomarkers": { "sleep_hours": 7.5, "glucose_mg_dl": 95, "hrv_ms": 55 },
    "recorded_at": "2026-06-09T12:00:00+00:00",
    "insight": {
      "summary": "…",
      "wellness_score": 85,
      "recommendations": [
        { "title": "…", "description": "…", "category": "sleep" }
      ],
      "generated_by": { "provider": "gemini", "model": "gemini-2.5-flash" }
    },
    "created_at": "…"
  }
}
```
> `generated_by` reflete o provedor ativo (`LLM_PROVIDER`): `gemini`,
> `anthropic` ou `mock`. Ex.: `{ "provider": "anthropic", "model":
> "claude-haiku-4-5" }`.

Validação: `sleep_hours` 0–24; `glucose_mg_dl` 20–600; `hrv_ms` 1–300;
`recorded_at` opcional (data, não futura).

### `GET /readings`
Histórico do usuário (mais recentes primeiro), cada item com seu `insight`.
`200 { "data": [ HealthReading, ... ] }`.

### `GET /readings/{id}`
Detalhe de uma leitura do próprio usuário. `404` se inexistente ou de outro
usuário.

---

## Tendências (feature diferencial)  _(auth)_

### `GET /trends`
Análise do histórico recente pela IA.
```json
// 200
{
  "data": {
    "overview": "…",
    "signals": [ { "metric": "hrv_ms", "direction": "falling", "note": "…" } ],
    "alerts": [ "Seu HRV caiu em 3 leituras seguidas — …" ],
    "generated_by": { "provider": "gemini", "model": "gemini-2.5-flash" }
  }
}
```

---

## Exemplo com cURL
```bash
# Login
TOKEN=$(curl -s http://localhost:9000/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@health.test","password":"password"}' | jq -r .data.token)

# Registrar leitura
curl -s http://localhost:9000/api/readings \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"sleep_hours":5,"glucose_mg_dl":140,"hrv_ms":28}' | jq

# Tendências
curl -s http://localhost:9000/api/trends -H "Authorization: Bearer $TOKEN" | jq
```
