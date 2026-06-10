# Arquitetura

## Visão geral

```
┌───────────────────────┐         HTTPS/JSON          ┌──────────────────────────────┐
│   App Mobile (Expo)    │  ───────────────────────▶   │   Nginx  (porta 9000)        │
│  React Native 0.85     │  ◀───────────────────────   │   → PHP-FPM (Laravel 13)     │
│  - Login/Token Bearer  │                             │                              │
│  - Dashboard / Trends  │                             │   PostgreSQL 16              │
└───────────────────────┘                             └──────────────┬───────────────┘
                                                                      │ chamada à IA
                                                                      ▼
                                                        ┌──────────────────────────────┐
                                                        │  LLM via REST (provedor       │
                                                        │  plugável: Gemini | Anthropic)│
                                                        │  ou Mock (determinístico,     │
                                                        │  só em testes)                │
                                                        └──────────────────────────────┘
```

Todos os serviços do backend sobem com `docker compose up` (ver
[`runbooks/local-setup.md`](runbooks/local-setup.md)).

## Camadas do backend (Layered Architecture)

O fluxo de uma requisição atravessa camadas com responsabilidade única:

```
Request HTTP
   │
   ▼
FormRequest  ── valida e tipa a entrada (1ª barreira de segurança)
   │
   ▼
Controller   ── fino: monta DTO, delega ao Service, devolve Resource
   │
   ▼
Service      ── REGRA DE NEGÓCIO: orquestra repositório + IA, transações
   │   │
   │   └────────────▶ AiHealthAdvisor (interface)
   │                     ├─ AbstractJsonHealthAdvisor (base: DTOs, parse, retry)
   │                     │    ├─ GeminiHealthAdvisor    (HTTP → Google Gemini)
   │                     │    └─ AnthropicHealthAdvisor (HTTP → Claude)
   │                     └─ MockHealthAdvisor (determinístico / só em testes)
   ▼
Repository   ── isola as queries (Eloquent), escopadas por usuário
   │
   ▼
PostgreSQL
   │
   ▼
Resource     ── serializa a resposta (contrato estável da API)
```

### Por que cada camada existe
| Camada | Responsabilidade | Não faz |
| ------ | ---------------- | ------- |
| **FormRequest** | Validar/normalizar input | Regra de negócio |
| **Controller** | HTTP in/out, montar DTO, delegar | Queries, IA, regra |
| **Service** | Orquestrar, transações, regra | SQL direto, HTTP da IA cru |
| **Repository** | Persistência e leitura | Regra de negócio |
| **AiHealthAdvisor** | Fronteira da IA | Conhecer HTTP no Service |
| **Resource** | Forma da resposta | Buscar dados |

## SOLID aplicado
- **S (Single Responsibility):** cada classe tem um motivo para mudar
  (ex.: `HealthPromptBuilder` só monta prompts; `EloquentHealthReadingRepository`
  só faz persistência).
- **O (Open/Closed):** novo provedor de IA = nova classe implementando
  `AiHealthAdvisor` (ou estendendo `AbstractJsonHealthAdvisor`), sem tocar nos
  Services — foi exatamente assim que o `GeminiHealthAdvisor` foi adicionado.
- **L (Liskov):** `MockHealthAdvisor`, `AnthropicHealthAdvisor` e
  `GeminiHealthAdvisor` são intercambiáveis — qualquer um satisfaz o contrato.
- **I (Interface Segregation):** contratos pequenos e focados
  (`AiHealthAdvisor`, `HealthReadingRepository`).
- **D (Dependency Inversion):** Services dependem de **interfaces** em
  `app/Contracts`; o `AppServiceProvider` decide a implementação.

## Principais componentes (backend)

| Arquivo | Papel |
| ------- | ----- |
| `app/Contracts/AiHealthAdvisor.php` | Interface da IA |
| `app/Contracts/HealthReadingRepository.php` | Interface de dados |
| `app/Services/HealthReadingService.php` | Registrar leitura + interpretar |
| `app/Services/TrendAnalysisService.php` | Análise de tendências (diferencial) |
| `app/Services/Ai/AbstractJsonHealthAdvisor.php` | Base HTTP/JSON dos provedores (DTOs, parse, retry) |
| `app/Services/Ai/GeminiHealthAdvisor.php` | Integração HTTP com o Google Gemini |
| `app/Services/Ai/AnthropicHealthAdvisor.php` | Integração HTTP com o Claude |
| `app/Services/Ai/MockHealthAdvisor.php` | Conselheiro determinístico (só em testes) |
| `app/Services/Ai/HealthPromptBuilder.php` | Engenharia de prompt |
| `app/Repositories/EloquentHealthReadingRepository.php` | Queries Eloquent |
| `app/Http/Controllers/Api/*` | Controllers REST |
| `app/Providers/AppServiceProvider.php` | Bindings de DI (interfaces→impl) |

## Fluxo: registrar uma leitura (`POST /api/readings`)
1. `StoreHealthReadingRequest` valida sono/glicose/HRV.
2. `HealthReadingController` monta `BiomarkerData` (DTO) e chama o Service.
3. `HealthReadingService::record()` abre transação: persiste a leitura
   (Repository), chama `AiHealthAdvisor::interpret()`, persiste o insight.
4. A resposta volta como `HealthReadingResource` (201 Created).

## Mobile (arquitetura limpa)
```
mobile/src/
├── api/          # cliente HTTP (fetch) + tipos espelhando a API
├── auth/         # AuthContext (estado de sessão) + storage seguro do token
├── components/   # primitivos de UI reutilizáveis
├── screens/      # telas (Login, Dashboard, AddReading, Trends)
├── theme.ts      # tokens de design centralizados
└── config.ts     # URL da API (EXPO_PUBLIC_API_URL)
```
A UI só conhece o módulo `api/`; o `AuthContext` é a fonte única de verdade da
sessão. Sem acoplamento entre telas e detalhes de rede/armazenamento.
