# 0003 — Integrar a IA via HTTP REST (não via SDK)

**Status:** Aceito

## Contexto
A Anthropic oferece um SDK PHP oficial (`anthropic-ai/sdk`, atualmente 0.x) e uma
API REST estável (`anthropic-version: 2023-06-01`).

## Decisão
Implementar `AnthropicHealthAdvisor` chamando a **API REST diretamente** com o
HTTP client do Laravel, em vez de depender do SDK 0.x. O mesmo princípio foi
reaplicado ao **Gemini** (`GeminiHealthAdvisor`) — ambos partilham a base
`AbstractJsonHealthAdvisor` (ver [0007](0007-multi-provider-real-ai.md)).

## Consequências
- ✅ Contrato estável e explícito (didático: mostra endpoint, headers, corpo).
- ✅ Sem acoplamento a uma dependência 0.x em evolução; build reprodutível.
- ✅ Trivial de mockar/instrumentar (timeout, logging, **retry** com `Http::fake`).
- ✅ Mesmo padrão serve a múltiplos provedores REST sem trazer N SDKs.
- ➖ Reimplementamos pequenas conveniências do SDK (parsing) — encapsuladas e
  testáveis. O SDK fica documentado como alternativa.
