# 0001 — Arquitetura em camadas (Controller/Service/Repository)

**Status:** Aceito

## Contexto
O desafio exige separação clara de responsabilidades e aplicação de SOLID/Clean
Code. Lógica de negócio em controllers ("fat controllers") é difícil de testar e
evoluir.

## Decisão
Adotar **Layered Architecture**:
- **Controller** — HTTP e validação (via FormRequest), sem regra de negócio.
- **Service** — regra de negócio e orquestração (repositório + IA + transações).
- **Repository** — acesso a dados, atrás de uma interface.

Controllers e Services dependem de **interfaces** (`app/Contracts`), com bindings
no `AppServiceProvider` (Inversão de Dependência).

## Consequências
- ✅ Testável (mock de interfaces), baixo acoplamento, fácil trocar implementações.
- ✅ Caminho previsível para novos endpoints (ver skill `new-endpoint`).
- ➖ Mais arquivos/cerimônia que um CRUD "anêmico" — aceitável pelo ganho de
  clareza e por ser material didático.
