<?php

declare(strict_types=1);

/**
 * Configuração da integração com modelos de linguagem (LLM).
 *
 * Centraliza os parâmetros do provedor de IA num único lugar (12-factor:
 * configuração via ambiente). Os Services nunca leem getenv() diretamente —
 * eles dependem desta config, o que facilita testes e troca de provedor.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Provedor ativo
    |--------------------------------------------------------------------------
    | Define qual implementação de AiHealthAdvisor será injetada.
    | Valores suportados:
    |   - "anthropic" : API do Claude (Anthropic) — paga (créditos pré-pagos).
    |   - "gemini"    : API do Google Gemini — possui camada gratuita.
    |   - "mock"      : conselheiro determinístico, SEM rede (usado em testes).
    |
    | Em "anthropic"/"gemini" usamos SEMPRE a IA real: se a chave estiver
    | ausente ou a chamada falhar, o erro sobe (não há fallback silencioso para
    | o mock). O "mock" só é usado quando selecionado explicitamente aqui.
    */
    'provider' => env('LLM_PROVIDER', 'anthropic'),

    /*
    |--------------------------------------------------------------------------
    | Timeout das chamadas à IA (segundos)
    |--------------------------------------------------------------------------
    | Evita que uma requisição fique pendurada indefinidamente caso o provedor
    | demore a responder (resiliência / proteção contra exaustão de recursos).
    */
    'timeout' => (int) env('LLM_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Driver Anthropic (Claude)
    |--------------------------------------------------------------------------
    | Integração via API REST oficial (https://docs.anthropic.com).
    | Headers obrigatórios: x-api-key, anthropic-version.
    */
    'anthropic' => [
        'api_key'  => env('ANTHROPIC_API_KEY'),
        'base_url' => rtrim(env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'), '/'),
        'version'  => env('ANTHROPIC_VERSION', '2023-06-01'),
        'model'    => env('ANTHROPIC_MODEL', 'claude-haiku-4-5'),
        // Limite de tokens da resposta. Suficiente para resumo + recomendações.
        'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 1024),
    ],

    /*
    |--------------------------------------------------------------------------
    | Driver Gemini (Google)
    |--------------------------------------------------------------------------
    | Integração via Generative Language API
    | (https://ai.google.dev/gemini-api/docs). Autenticação por header
    | `x-goog-api-key`. O modelo vai na URL do endpoint generateContent.
    | Modelo padrão `gemini-2.5-flash`: rápido e na camada gratuita. (Atenção:
    | a cota free varia por conta/modelo — alguns, como `gemini-2.0-flash`,
    | podem vir com limite 0; troque GEMINI_MODEL se receber HTTP 429.)
    | Obter chave: https://aistudio.google.com/apikey
    */
    'gemini' => [
        'api_key'  => env('GEMINI_API_KEY'),
        'base_url' => rtrim(env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com'), '/'),
        'model'    => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        // Limite de tokens da resposta. Suficiente para resumo + recomendações.
        'max_tokens' => (int) env('GEMINI_MAX_TOKENS', 1024),
        // Orçamento de "thinking" (modelos 2.5). 0 = desligado: para saída JSON
        // estruturada não queremos raciocínio interno consumindo os tokens da
        // resposta (senão o JSON some por MAX_TOKENS). Use -1 para OMITIR o
        // campo (modelos antigos sem suporte a thinking, ex.: gemini-2.0-flash).
        'thinking_budget' => (int) env('GEMINI_THINKING_BUDGET', 0),
    ],

];
