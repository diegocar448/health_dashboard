# Architecture Decision Records (ADRs)

Registros curtos e imutáveis das decisões arquiteturais relevantes. Cada ADR
segue o formato **Contexto → Decisão → Consequências**. Novas decisões que
substituam uma anterior referenciam o ADR antigo como "supersede".

| # | Decisão | Status |
| - | ------- | ------ |
| [0001](0001-layered-architecture.md) | Arquitetura em camadas (Controller/Service/Repository) | Aceito |
| [0002](0002-anthropic-llm-provider.md) | Anthropic Claude como provedor de IA | Aceito · estendido por 0007 |
| [0003](0003-rest-http-over-sdk.md) | Integrar a IA via HTTP REST (não via SDK) | Aceito |
| [0004](0004-token-auth-sanctum.md) | Autenticação por token com Sanctum | Aceito |
| [0005](0005-mock-advisor-fallback.md) | Conselheiro mock como fallback/teste | Parcial. substituído por 0007 |
| [0006](0006-trends-differential-feature.md) | Tendências/anomalias como feature diferencial | Aceito |
| [0007](0007-multi-provider-real-ai.md) | Multi-provider (Gemini), IA real sem fallback + retry | Aceito |
