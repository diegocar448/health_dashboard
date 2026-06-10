# 0002 — Anthropic Claude como provedor de IA

**Status:** Aceito · estendido por [0007](0007-multi-provider-real-ai.md)
(Google Gemini adicionado como provedor alternativo).

## Contexto
O desafio pede integração com uma API de LLM (OpenAI, Anthropic, etc.). É preciso
escolher um provedor e um modelo.

## Decisão
Usar **Anthropic Claude**, modelo **`claude-haiku-4-5`** (rápido e econômico,
adequado para interpretar biomarcadores e gerar JSON curto). A escolha é coerente
com o ambiente de desenvolvimento (Claude Code) e abstraída atrás de
`AiHealthAdvisor`, permitindo trocar de provedor sem afetar os Services.

## Consequências
- ✅ Modelo barato/rápido para o caso de uso; troca de modelo é só config.
- ✅ Provedor plugável (basta nova implementação da interface) — confirmado ao
  adicionar o **Google Gemini** depois (ver [0007](0007-multi-provider-real-ai.md)).
- ➖ Requer `ANTHROPIC_API_KEY` e **créditos** para uso real. Como alternativa de
  custo zero, o projeto passou a suportar o Gemini (camada gratuita).
