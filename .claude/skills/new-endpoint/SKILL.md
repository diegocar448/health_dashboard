---
name: new-endpoint
description: Adiciona um novo endpoint REST no backend seguindo a arquitetura em camadas do projeto (Controller fino → Service → Repository), com validação, Resource e teste.
---

# Skill: novo endpoint REST

Fluxo reutilizável para criar um endpoint mantendo SOLID/Clean Code e o padrão
do projeto. Use ao adicionar qualquer rota nova ao backend Laravel.

## Passos
1. **Contrato primeiro (se tocar dados/IA):** defina/estenda a interface em
   `app/Contracts/` e registre o binding em `App\Providers\AppServiceProvider`.
2. **Validação:** crie um `FormRequest` em `app/Http/Requests/` com regras
   estritas (tipos + faixas). Mensagens em pt-BR.
3. **DTO (se houver entrada estruturada):** crie um `readonly` em `app/DTOs/`.
4. **Repository:** adicione o método de acesso a dados (escopado por usuário).
5. **Service:** implemente a regra de negócio/orquestração em `app/Services/`.
   Nada de SQL ou HTTP de IA cru fora das camadas próprias.
6. **Controller:** método **fino** em `app/Http/Controllers/Api/` — recebe o
   FormRequest, monta o DTO, chama o Service, devolve um Resource com o status
   HTTP correto.
7. **Resource:** serialize a resposta em `app/Http/Resources/`.
8. **Rota:** registre em `routes/api.php` com o middleware adequado
   (`auth:sanctum`, `throttle:*`).
9. **Teste:** adicione um Feature test em `backend/tests/Feature/` cobrindo o
   caminho feliz, validação (422) e acesso negado (401/404).

## Checklist de revisão
- [ ] Controller sem regra de negócio?
- [ ] Dados escopados ao usuário autenticado (anti-IDOR)?
- [ ] Entrada validada com faixas/tipos?
- [ ] Status HTTP semântico (201/200/404/422)?
- [ ] Teste cobrindo sucesso + erro?
- [ ] `declare(strict_types=1)` e comentários explicando o "porquê"?
