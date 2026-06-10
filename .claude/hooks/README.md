# Hooks (guardrails)

Scripts de automação/verificação que podem ser conectados ao Claude Code via
`.claude/settings.json` (chave `hooks`). Ficam aqui como **exemplos opcionais** —
não vêm ativados por padrão para não interferir no ambiente de quem clona o repo.

## Exemplo disponível
- [`guard-no-secrets.sh`](guard-no-secrets.sh) — bloqueia commits/edições que
  introduzam segredos óbvios (ex.: `ANTHROPIC_API_KEY=sk-...`) em arquivos
  versionados.

## Como ativar (exemplo PreToolUse)
Adicione ao `.claude/settings.json`:
```json
{
  "hooks": {
    "PreToolUse": [
      {
        "matcher": "Bash(git commit:*)",
        "hooks": [
          { "type": "command", "command": "./.claude/hooks/guard-no-secrets.sh" }
        ]
      }
    ]
  }
}
```
Consulte a documentação de hooks do Claude Code para o formato completo.
