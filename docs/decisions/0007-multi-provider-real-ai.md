# 0007 — Multi-provider (Gemini), IA real sem fallback silencioso e retry

**Status:** Aceito ·
estende [0002](0002-anthropic-llm-provider.md) ·
revisa [0005](0005-mock-advisor-fallback.md)

## Contexto
Com o Anthropic exigindo créditos pré-pagos, ficamos sem uma forma de custo zero
de exercitar a IA real. Além disso, o _fallback_ automático para o mock
(ver [0005](0005-mock-advisor-fallback.md)) **mascarava falhas**: quando a chamada
ao Claude falhava (créditos esgotados, modelo indisponível), a app respondia com
o mock e a UI exibia `provider: mock`, sem deixar claro que a IA real havia
quebrado. Isso atrapalha tanto o uso quanto a depuração.

## Decisão
1. **Adicionar o Google Gemini** como provedor selecionável
   (`LLM_PROVIDER=gemini`), modelo padrão `gemini-2.5-flash` — tem **camada
   gratuita**. Anthropic e Gemini agora compartilham a base
   `AbstractJsonHealthAdvisor` (monta DTOs, decodifica JSON, aplica resiliência);
   cada provedor só implementa `requestCompletion()` + `providerName()`.
2. **Remover o fallback silencioso.** Em `anthropic`/`gemini`, falhas (sem chave,
   erro HTTP, JSON inválido) **sobem como exceção** e ficam visíveis. O `mock`
   passa a ser um driver **explícito** (`LLM_PROVIDER=mock`), usado nos testes —
   forçado em `Tests\TestCase::setUp()` (o `env_file` do Docker injeta
   `LLM_PROVIDER` e venceria o `<env>` do `phpunit.xml`).
3. **Resiliência sem mascarar.** Erros **transitórios** (conexão, 429, 500, 502,
   503, 504) têm _retry_ com backoff (3 tentativas, 600ms→1200ms). Erros
   **definitivos** (400/401/403/404) não são re-tentados.
4. **Gemini 2.5 — desligar "thinking"** (`thinkingBudget: 0`): caso contrário o
   raciocínio interno consome os `maxOutputTokens` e a resposta JSON some
   (`finishReason: MAX_TOKENS`). Configurável via `GEMINI_THINKING_BUDGET`.

## Consequências
- ✅ IA real sem custo via Gemini (free tier); Anthropic continua disponível.
- ✅ Falhas reais ficam visíveis (melhor honestidade de dados e depuração).
- ✅ Picos transitórios do provedor (503 "high demand") são absorvidos pelo retry.
- ➖ Sem chave/saldo válidos, os endpoints de IA retornam erro (em vez de mock) —
  comportamento desejado, mas exige a chave configurada para uso real.
- ⚠️ Cota gratuita varia por conta/modelo: alguns (ex.: `gemini-2.0-flash`) podem
  vir com limite 0 (HTTP 429) — daí o padrão `gemini-2.5-flash`.
