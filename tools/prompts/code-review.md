# Prompt template — Revisão de código (uso com IA)

Prompt reutilizável para pedir a um agente de IA uma revisão focada deste
projeto, alinhada aos seus princípios.

```
Revise o diff a seguir do projeto Health Dashboard (Laravel 13 + Expo).
Avalie especificamente:

1. Camadas: o Controller está fino (sem regra de negócio)? Regra mora no Service?
   Queries só no Repository?
2. SOLID/DIP: dependências são de interfaces (app/Contracts), não de classes
   concretas?
3. Segurança (OWASP): toda entrada é validada? Dados escopados ao usuário
   (anti-IDOR)? Nenhum segredo logado/commitado? Status HTTP corretos?
4. IA: chamadas passam por AiHealthAdvisor com fallback? Nada de HTTP cru fora
   da implementação Anthropic?
5. Testes: a mudança de comportamento tem teste cobrindo sucesso e erro?
6. Clean Code/PSR-12: nomes expressivos, funções coesas, declare(strict_types=1),
   comentários explicando o "porquê".

Liste achados por severidade (alto/médio/baixo) com arquivo:linha e a correção
sugerida. Reporte tudo; a filtragem é feita depois.
```
