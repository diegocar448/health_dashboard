---
name: run-tests
description: Executa a suíte de testes do backend (PHPUnit) dentro do Docker, com o conselheiro de IA forçado para mock. Use após qualquer mudança no backend.
---

# Skill: rodar os testes

## Com a stack de pé
```bash
docker compose exec app php vendor/bin/phpunit
```

## Sem subir a stack (imagem já construída)
```bash
docker run --rm -v "$PWD/backend":/var/www/html -w /var/www/html \
  health_app php vendor/bin/phpunit
```

## Notas
- `phpunit.xml` usa **SQLite em memória** e força `LLM_PROVIDER=mock` — os testes
  não tocam a rede nem dependem de `ANTHROPIC_API_KEY`.
- Ao corrigir um bug, **escreva o teste que o reproduz** antes do fix.
- Suítes: `tests/Feature` (HTTP ponta a ponta) e `tests/Unit` (lógica isolada).
