# Health Dashboard MVP 🫀

MVP de um aplicativo mobile de acompanhamento de saúde. O usuário registra
biomarcadores básicos (**horas de sono**, **glicose** e **HRV**), o backend os
envia para uma **API de IA (Anthropic Claude ou Google Gemini)** que os
interpreta, e o app exibe um **dashboard** com os dados, uma **pontuação de
bem-estar** e **3 recomendações de hábitos diários**.

> **Feature diferencial:** análise de **tendências e anomalias** — a IA olha o
> histórico de leituras e detecta padrões ao longo do tempo (ex.: _"seu HRV caiu
> em 3 leituras seguidas"_), atuando ativamente na experiência do usuário.

---

## 🧱 Stack

| Camada        | Tecnologia                                              |
| ------------- | ------------------------------------------------------- |
| Mobile        | **React Native 0.85 / Expo SDK 56** (TypeScript)        |
| Backend (API) | **PHP 8.4 / Laravel 13** (arquitetura em camadas)       |
| Banco         | **PostgreSQL 16**                                        |
| IA            | **Gemini** (`gemini-2.5-flash`) ou **Claude** (`claude-haiku-4-5`) via REST |
| Infra         | **Docker + Docker Compose** (app em `localhost:9000`)   |
| Testes        | **PHPUnit** (Feature + Unit)                            |

---

## 🚀 Início rápido

### 1. Backend + Banco (Docker)

Pré-requisito: Docker + Docker Compose.

```bash
# Na raiz do projeto:
docker compose up --build
```

Isso sobe **três serviços** (PostgreSQL, PHP-FPM/Laravel e Nginx). A API fica em:

```
http://localhost:9000
```

As migrations rodam automaticamente no boot. Para popular dados de
demonstração (usuário + histórico):

```bash
docker compose exec app php artisan db:seed
```

> 🔑 **Chave da IA:** escolha o provedor em `LLM_PROVIDER` e preencha a chave
> em [`backend/.env`](backend/.env.example):
>
> - `gemini` — **Google Gemini** (`gemini-2.5-flash`), tem **camada gratuita**
>   ([obter chave](https://aistudio.google.com/apikey)).
> - `anthropic` — **Claude** (`claude-haiku-4-5`), pago (créditos pré-pagos via
>   [console](https://console.anthropic.com/)).
>
> A IA usa **dados reais**: se a chave faltar ou a chamada falhar, o erro
> aparece — **não há fallback silencioso para o mock**. O provedor `mock`
> (determinístico, offline) ainda existe, mas só roda quando selecionado
> explicitamente (`LLM_PROVIDER=mock`) — é o que os **testes** usam.

### 2. Mobile (Expo)

```bash
cd mobile
npm install
cp .env.example .env     # ajuste EXPO_PUBLIC_API_URL se necessário
npm start                # abra no Expo Go (QR code) ou pressione "w" (web)
```

> Em dispositivo físico na mesma rede Wi-Fi, troque `localhost` pelo IP da sua
> máquina em `EXPO_PUBLIC_API_URL` (ex.: `http://192.168.0.10:9000/api`).

**Credenciais de demonstração:** `demo@health.test` / `password` (após o seed).

### 2b. Expor a API via ngrok (acesso externo / APK em dispositivo físico)

Se você quiser testar o APK em um celular **sem precisar estar na mesma rede**,
ou compartilhar a API com outras pessoas sem hospedar na nuvem, use o
[ngrok](https://ngrok.com) — ele cria um túnel HTTPS público para o Docker local.

**Pré-requisito:** conta gratuita em [ngrok.com](https://ngrok.com) (plano free é suficiente).

```bash
# 1. Instalar o ngrok sem sudo (Linux/WSL) — baixa o binário direto:
mkdir -p ~/.local/bin
curl -sSL https://bin.equinox.io/c/bNyj1mQVY4c/ngrok-v3-stable-linux-amd64.tgz \
  | tar -xz -C ~/.local/bin
#    macOS: brew install ngrok
#    Windows: baixe o .zip em https://ngrok.com/download

# 2. Autenticar uma vez com seu token (painel ngrok → "Your Authtoken"):
~/.local/bin/ngrok config add-authtoken SEU_TOKEN_AQUI

# 3. Com o Docker rodando (docker compose up), abra o túnel na porta 9000:
~/.local/bin/ngrok http 9000
```

O ngrok exibe uma URL pública como `https://abc123.ngrok-free.app`. Use-a no app:

```bash
# mobile/.env
EXPO_PUBLIC_API_URL=https://abc123.ngrok-free.app/api
```

Reinicie o Metro (`npm start`) para aplicar a variável.

> ⚠️ **O ngrok precisa estar rodando enquanto você usa o app** — ele é o ponte
> entre o celular e o Docker local. Se fechar o terminal do ngrok, o app perde
> a conexão com a API ("Não foi possível conectar ao servidor").
>
> A URL muda a cada vez que você reinicia o ngrok (plano free). Quando isso
> ocorrer: pare o ngrok, rode `ngrok http 9000` de novo, copie a nova URL,
> atualize `mobile/.env` e reconstrua o APK.

> **Para gerar um APK** com a URL fixa: configure `.env` com a URL do ngrok
> **antes** de rodar `npx eas build --platform android --profile preview`.
> O Expo embute a variável no bundle no momento do build — não é possível
> trocar a URL sem rebuildar.

### 3. Testes

```bash
docker compose exec app php vendor/bin/phpunit
# ou, sem o stack de pé:
docker run --rm -v "$PWD/backend":/var/www/html -w /var/www/html health_app php vendor/bin/phpunit
```

---

## 🏗️ Arquitetura (resumo)

Backend em **Layered Architecture** com separação clara de responsabilidades e
**Inversão de Dependência** (Controllers e Services dependem de _interfaces_):

```
HTTP → Controller → Service → Repository → Banco
                       │
                       └────→ AiHealthAdvisor (Anthropic | Gemini | Mock)
```

- **Controller** — recebe a requisição, valida (FormRequest), delega. _Sem
  regra de negócio._
- **Service** — orquestra repositório + IA, transações, regras.
- **Repository** — abstrai o acesso ao banco (queries isoladas, escopadas por
  usuário).
- **AiHealthAdvisor** (interface) — fronteira da IA; implementações HTTP
  `Anthropic` e `Gemini` (sobre a base comum `AbstractJsonHealthAdvisor`, com
  retry para erros transitórios) e `Mock` (determinístico, usado em testes).

📖 Detalhes completos em [`docs/architecture.md`](docs/architecture.md) ·
ADRs em [`docs/decisions/`](docs/decisions/) · API em [`docs/api.md`](docs/api.md).

---

## 🔐 Segurança (OWASP)

Decisões de segurança mapeadas ao **OWASP Top 10** em
[`docs/security-owasp.md`](docs/security-owasp.md): autenticação por token
(Sanctum), escopo de dados por usuário (anti-IDOR), validação rigorosa de
entrada, rate limiting (anti-brute-force), senhas com hash bcrypt, cabeçalhos
de segurança, segredos fora do código e mensagens de erro não-vazantes.

---

## 🗂️ Estrutura do projeto (padrão Claude Code)

```
health_dashboard_mvp/
├── CLAUDE.md                 # Memória/instruções do projeto para a IA
├── README.md
├── docker-compose.yml        # Sobe toda a stack (porta 9000)
├── docker/                   # Dockerfiles e configs (nginx, php)
├── docs/                     # Documentação
│   ├── architecture.md
│   ├── api.md
│   ├── security-owasp.md
│   ├── decisions/            # ADRs (Architecture Decision Records)
│   └── runbooks/             # Guias operacionais
├── .claude/                  # Configuração do Claude Code
│   ├── settings.json
│   ├── skills/               # Fluxos de IA reutilizáveis
│   └── hooks/                # Guardrails/automações
├── tools/
│   ├── scripts/              # Scripts utilitários (dev, test, fresh)
│   └── prompts/              # Templates de prompt reutilizáveis
├── backend/                  # API Laravel 13 (+ CLAUDE.md do módulo)
└── mobile/                   # App Expo/React Native (+ CLAUDE.md do módulo)
```

---

## 🤖 Relatório de uso de IA

Este projeto foi construído com forte orquestração de ferramentas de IA — o
que o próprio desafio encoraja. Abaixo, como e onde a IA foi usada.

### Ferramentas
- **Claude Code (Claude Opus 4.8)** — agente principal de desenvolvimento:
  scaffolding, arquitetura, geração de código comentado, testes, Docker e
  documentação.
- **Google Gemini (`gemini-2.5-flash`) ou Anthropic Claude (`claude-haiku-4-5`)**
  — IA **dentro do produto** (provedor plugável): interpreta biomarcadores e
  gera recomendações/tendências em tempo de execução.

### Como a IA foi orquestrada no desenvolvimento
1. **Levantamento de versões** — pesquisa web para fixar as últimas versões
   estáveis (Laravel 13, React Native 0.85 / Expo SDK 56, PostgreSQL 16) em vez
   de assumir do conhecimento prévio.
2. **Decisões de arquitetura primeiro** — alinhamento de provedor de IA, feature
   diferencial, banco e framework mobile **antes** de escrever código.
3. **Camadas guiadas por contratos** — interfaces (`AiHealthAdvisor`,
   `HealthReadingRepository`) definidas primeiro; implementações depois (DIP).
4. **Consulta à documentação oficial da API** da Anthropic (endpoint, headers,
   model IDs) antes de implementar a integração — nada "de cabeça".
5. **Verificação real** — build da imagem Docker e execução da suíte de testes
   para validar o código de fato, corrigindo erros de build (ex.: extensão
   `pdo_sqlite` exigindo `sqlite-dev`).

### O papel da IA no produto final (runtime)
- **Interpretação** (`POST /api/readings`): os biomarcadores viram um prompt; o
  Claude devolve resumo + pontuação + 3 recomendações (JSON).
- **Tendências** (`GET /api/trends`): o histórico vira um prompt; o Claude
  detecta direção de cada indicador e anomalias.
- **Resiliência sem mascarar**: erros transitórios do provedor (sobrecarga 503,
  rate-limit 429, falha de conexão) têm _retry_ automático com backoff; erros
  definitivos sobem de forma visível, em vez de serem escondidos pelo mock.

### Revisão humana
Todo código gerado foi revisado quanto a SOLID/Clean Code/PSR, segurança
(OWASP) e correção; os comentários foram mantidos didáticos propositalmente.

---

## 📹 Demonstração

▶️ **[Assistir à demonstração do app](App.mp4)** — clique para abrir o player de
vídeo do GitHub.

> 💡 Quer o vídeo **embutido** (tocando direto nesta página, sem precisar
> clicar)? Faça upload do `App.mp4` em uma [Release do GitHub](../../releases) e
> cole aqui a URL gerada (`…/assets/…`). Essa também é a forma recomendada de
> publicar o **APK** (66 MB) — assets de Release não incham o histórico do Git.
