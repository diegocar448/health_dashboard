# CLAUDE.md — Mobile (Expo / React Native)

Memória do módulo do app. Ver também o `CLAUDE.md` da raiz.

## Mapa rápido
- `src/api/` — cliente HTTP (`fetch`) + tipos que espelham a API.
- `src/auth/` — `AuthContext` (sessão) + `storage` seguro do token.
- `src/screens/` — telas (Login, Dashboard, AddReading, Trends).
- `src/components/` — primitivos de UI reutilizáveis.
- `src/theme.ts` — tokens de design. `src/config.ts` — URL da API.
- `App.tsx` — provider + navegação por estado (sem libs externas de navegação).

## Regras
- A UI fala com a API **somente** via `src/api/client.ts` (nunca `fetch` direto).
- Estado de sessão **somente** via `useAuth()`; token guardado com
  `expo-secure-store`.
- Sem "números mágicos" — use `theme`. Componentes pequenos e coesos.
- Tipar respostas com os tipos de `src/api/types.ts`.

## Comandos
```bash
npm install
npm start          # 'w' = web, QR = Expo Go
```
Config da API: `EXPO_PUBLIC_API_URL` em `.env` (ver `.env.example`).
