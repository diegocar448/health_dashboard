# CLAUDE.md — Backend (Laravel 13)

Memória do módulo de API. Ver também o `CLAUDE.md` da raiz e `docs/`.

## Mapa rápido
- `app/Contracts/` — interfaces (DIP). Comece por aqui ao mexer em dados/IA.
- `app/Services/` — regra de negócio; `app/Services/Ai/` — integração de IA.
- `app/Repositories/` — acesso a dados (Eloquent), escopado por usuário.
- `app/Http/Controllers/Api/` — controllers finos.
- `app/Http/Requests/` — validação (FormRequests).
- `app/Http/Resources/` — forma das respostas.
- `app/DTOs/` — objetos imutáveis de transferência.
- `routes/api.php` — rotas (prefixo `/api`, middleware `auth:sanctum`/`throttle`).
- `app/Providers/AppServiceProvider.php` — bindings interface→implementação.

## Regras
- Controller **não** tem regra de negócio nem query.
- IA **somente** via `AiHealthAdvisor` (nunca HTTP cru num Service).
- Toda query escopada ao usuário autenticado (anti-IDOR).
- `declare(strict_types=1)` em todo arquivo; PSR-12; comentários do "porquê".
- Mudou comportamento? Atualize/adicione teste em `tests/`.

## Comandos
```bash
php artisan migrate --force
php artisan db:seed
php vendor/bin/phpunit
```

## IA / config
- Config em `config/llm.php`. `LLM_PROVIDER` escolhe o driver:
  - `anthropic` (Claude, pago) · `gemini` (Google, tem free tier) · `mock`.
- **Sem fallback silencioso**: em `anthropic`/`gemini`, falha (sem chave, HTTP,
  JSON inválido) **sobe como erro**. O `mock` só roda se selecionado explícito.
- Drivers HTTP herdam de `AbstractJsonHealthAdvisor` (monta DTOs + parseia JSON);
  cada provedor só implementa `requestCompletion()` + `providerName()`.
- Testes forçam `mock` em `Tests\TestCase::setUp()` (o env_file do Docker injeta
  `LLM_PROVIDER` e vence o `<env>` do phpunit.xml — por isso a config é forçada).
- Gemini 2.5: `GEMINI_THINKING_BUDGET=0` desliga o "thinking" (senão consome os
  `maxOutputTokens` e o JSON some). Alguns modelos têm free tier 0 (HTTP 429).
