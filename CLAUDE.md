# CLAUDE.md — Memória do projeto

Instruções e contexto para agentes de IA (Claude Code) trabalhando neste
repositório. Mantenha este arquivo **focado e curto**; detalhes longos moram em
[`docs/`](docs/).

## O que é
MVP "Health Dashboard": app mobile (Expo/React Native) + API (Laravel 13) que
interpreta biomarcadores com IA (Anthropic Claude) e devolve recomendações e
análise de tendências. Backend exposto em `localhost:9000` via Docker.

## Layout
- `backend/` — API Laravel 13 (ver [`backend/CLAUDE.md`](backend/CLAUDE.md)).
- `mobile/` — App Expo/React Native (ver [`mobile/CLAUDE.md`](mobile/CLAUDE.md)).
- `docker/`, `docker-compose.yml` — infraestrutura (porta **9000**).
- `docs/` — arquitetura, API, segurança, ADRs, runbooks.
- `.claude/` — skills e hooks reutilizáveis.
- `tools/` — scripts e templates de prompt.

## Princípios inegociáveis
- **Camadas:** Controller (HTTP/validação) → Service (regra/orquestração) →
  Repository (dados). Controllers **sem** regra de negócio.
- **SOLID/DIP:** dependa de interfaces em `app/Contracts`, nunca de classes
  concretas. Bindings em `App\Providers\AppServiceProvider`.
- **IA atrás de `AiHealthAdvisor`:** nunca chame a API de IA direto de um
  Service/Controller — sempre via a interface. Provedores HTTP (`Gemini`,
  `Anthropic`) herdam de `AbstractJsonHealthAdvisor`. **Sem fallback
  silencioso:** falha de IA real sobe como erro; `mock` só quando selecionado
  explicitamente (`LLM_PROVIDER=mock`, usado em testes).
- **Segurança primeiro:** valide toda entrada (FormRequest), escope dados por
  usuário, nunca logue segredos. Ver [`docs/security-owasp.md`](docs/security-owasp.md).
- **Código didático:** comentários explicando o "porquê", em pt-BR, PSR-12,
  `declare(strict_types=1)`.

## Comandos
```bash
docker compose up --build              # sobe a stack (porta 9000)
docker compose exec app php artisan db:seed
docker compose exec app php vendor/bin/phpunit   # testes
cd mobile && npm install && npm start  # app
```
Atalhos em [`tools/scripts/`](tools/scripts/).

## Convenções ao gerar código
- Novo endpoint? Siga o fluxo em [`.claude/skills/new-endpoint/SKILL.md`](.claude/skills/new-endpoint/SKILL.md).
- Sempre acompanhe mudanças de comportamento com testes (`backend/tests`).
- LLM: provedor via `LLM_PROVIDER` (`gemini` → `gemini-2.5-flash` · `anthropic`
  → `claude-haiku-4-5` · `mock`). Não invente model IDs.
- Datas relativas viram absolutas na documentação.
