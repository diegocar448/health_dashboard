# Segurança — Mapeamento OWASP Top 10 (2021)

Como o MVP se defende, item a item. O objetivo é "à prova de pentest" no escopo
de um MVP — controles reais, não teatro de segurança.

| OWASP | Risco | Mitigação neste projeto |
| ----- | ----- | ----------------------- |
| **A01 — Broken Access Control** | Acessar dados de outro usuário (IDOR) | Toda query é **escopada por usuário** via relação (`$user->healthReadings()`); `findForUser` nunca retorna recurso alheio. Recurso de terceiro → `404` (não revela existência). Rotas sensíveis sob `auth:sanctum`. |
| **A02 — Cryptographic Failures** | Senhas/segredos expostos | Senhas com **hash bcrypt** (cast `hashed`). Token Bearer armazenado no dispositivo via **expo-secure-store** (keychain/keystore). Segredos só em `.env` (fora do versionamento). |
| **A03 — Injection** | SQLi, dados malformados | **Eloquent/PDO** com binding parametrizado (sem SQL cru). **Validação rigorosa** (FormRequests) com faixas e tipos. |
| **A04 — Insecure Design** | Falhas de projeto | **Camadas** com responsabilidade única; validação como contrato; IA atrás de interface, com _retry_ para erros transitórios e falhas visíveis (sem mascarar). |
| **A05 — Security Misconfiguration** | Config insegura | `APP_DEBUG=false` em produção; `expose_php=Off`, `server_tokens off`; **cabeçalhos de segurança** (`SecurityHeaders` middleware + nginx): `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Content-Security-Policy`. Acesso a dotfiles negado no nginx. |
| **A06 — Vulnerable Components** | Dependências desatualizadas | Versões **mais recentes** (Laravel 13, PostgreSQL 16, Sanctum 4, Expo SDK 56). `composer.lock`/`package.json` versionados. |
| **A07 — Identification & Auth Failures** | Força bruta, enumeração | **Rate limiting** no login (`throttle:5,1`) e cadastro (`throttle:10,1`). Senha forte mínima (`Password::min(8)`). Login com mensagem **genérica** ("Credenciais inválidas") — não revela se o e-mail existe. |
| **A08 — Software & Data Integrity** | Mass assignment | `$fillable` explícito nos models; DTOs tipados; nada de `$guarded = []`. |
| **A09 — Logging & Monitoring** | Falta de rastro | Falhas da IA sobem como exceção e são **logadas** pelo handler do framework (com a mensagem do provedor), sem vazar segredos. Erros de servidor não expõem stack trace ao cliente. |
| **A10 — SSRF** | Requisições forjadas | A única saída HTTP do servidor é para as **URLs fixas** das APIs de IA (Anthropic/Gemini, de config), nunca para URLs vindas do usuário. |

## Boas práticas adicionais
- **Timeout** nas chamadas à IA (evita exaustão de recursos / pendurar conexão).
- **CORS** restrito a `api/*`, sem credenciais por cookie (auth por token).
- **Princípio do menor privilégio** no banco (usuário dedicado `health`).
- **Mensagens de erro padronizadas** em JSON, sem detalhes internos em produção.

## Itens fora do escopo do MVP (recomendações para produção)
- HTTPS/TLS terminando no nginx (ou um proxy/LB à frente).
- Refresh tokens e expiração curta de tokens.
- WAF e verificação de dependências em CI (ex.: `composer audit`, `npm audit`).
- Verificação de e-mail e 2FA.
