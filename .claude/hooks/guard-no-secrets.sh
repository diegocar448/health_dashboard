#!/usr/bin/env bash
# Guardrail: impede que segredos óbvios entrem em arquivos versionados.
# Exemplo de hook (não ativado por padrão — ver README.md deste diretório).
set -euo pipefail

# Padrões considerados segredo em arquivos rastreados pelo git.
PATTERNS='ANTHROPIC_API_KEY=sk-|AWS_SECRET_ACCESS_KEY=.|-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----'

# Verifica apenas arquivos staged (ignora .env, que não deve ser versionado).
staged=$(git diff --cached --name-only --diff-filter=ACM 2>/dev/null | grep -v -E '(^|/)\.env$' || true)
[ -z "$staged" ] && exit 0

if echo "$staged" | xargs -r grep -nE "$PATTERNS" 2>/dev/null; then
    echo "🚫 Possível segredo detectado nos arquivos acima. Commit bloqueado." >&2
    echo "   Mova segredos para .env (não versionado)." >&2
    exit 1
fi

exit 0
