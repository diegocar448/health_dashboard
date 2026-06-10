# 0005 — Conselheiro mock como fallback e para testes

**Status:** Parcialmente substituído por [0007](0007-multi-provider-real-ai.md)
(o uso como _fallback automático_ foi removido; o mock como **driver de teste**
permanece).

## Contexto
Depender de um serviço externo (IA) cria dois problemas: a app quebra se a API
falhar/não tiver chave, e os testes ficariam lentos/instáveis e custariam tokens.

## Decisão (original)
Criar `MockHealthAdvisor` — implementação **determinística** baseada em regras —
que satisfaz a mesma interface `AiHealthAdvisor`. Ele era usado:
- **automaticamente** quando não havia `ANTHROPIC_API_KEY` ou o provedor era `mock`;
- como **fallback** dentro do `AnthropicHealthAdvisor` em caso de falha;
- nos **testes** (forçado via `phpunit.xml`).

## Revisão (ver [0007](0007-multi-provider-real-ai.md))
O fallback automático **mascarava falhas reais** (ex.: créditos esgotados,
modelo indisponível): a UI mostrava `provider: mock` sem deixar claro que a IA
real havia falhado. Por isso o fallback foi **removido** — falhas agora sobem
visíveis, com _retry_ para erros transitórios. O mock permanece **apenas** como
driver selecionável (`LLM_PROVIDER=mock`), usado nos testes.

## Consequências
- ✅ Testes rápidos, estáveis e sem rede (mock forçado em `Tests\TestCase`).
- ✅ Em produção/dev, falhas de IA ficam **visíveis** (não escondidas pelo mock).
- ➖ Não há mais "degradação graciosa" automática para o mock — é uma escolha
  deliberada para não enganar sobre a origem dos dados.
