# 0004 — Autenticação por token com Laravel Sanctum

**Status:** Aceito

## Contexto
O requisito de robustez OWASP pede controle de acesso real. O app mobile precisa
de um mecanismo simples e seguro para autenticar chamadas à API.

## Decisão
Usar **Laravel Sanctum** com **tokens Bearer pessoais**. As leituras são
escopadas ao usuário autenticado, garantindo isolamento de dados. O token é
guardado no dispositivo via `expo-secure-store`.

## Consequências
- ✅ Controle de acesso por usuário (anti-IDOR); padrão amplamente adotado.
- ✅ Sem estado de sessão/cookies — combina com app mobile e CORS simples.
- ➖ Sem refresh token/expiração curta no MVP (listado como melhoria de produção
  em `security-owasp.md`).
