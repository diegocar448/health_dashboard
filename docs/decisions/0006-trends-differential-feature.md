# 0006 — Tendências/anomalias como feature diferencial

**Status:** Aceito

## Contexto
O desafio sugere (não obriga) uma feature adicional que use IA de forma ativa na
experiência do usuário.

## Decisão
Implementar **análise de tendências e anomalias**: persistimos o histórico de
leituras e, em `GET /api/trends`, a IA interpreta a **evolução** dos biomarcadores
(direção de cada indicador) e gera **alertas** (ex.: "HRV em queda há 3 leituras").

## Por que faz sentido
Saúde é sobre **padrões ao longo do tempo**, não pontos isolados. A IA deixa de
apenas descrever um instante e passa a **interpretar a trajetória**, agregando
valor real e proativo ao usuário.

## Consequências
- ✅ Usa os dados já persistidos; IA como parte ativa da experiência.
- ✅ Reaproveita a mesma abstração `AiHealthAdvisor` (coesão).
- ➖ Requer histórico para ser útil — o seed já cria uma série com tendência.
