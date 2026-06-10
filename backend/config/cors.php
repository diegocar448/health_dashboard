<?php

declare(strict_types=1);

/**
 * Configuração de CORS.
 *
 * O app mobile (Expo) consome a API a partir de outra origem. Como usamos
 * autenticação por TOKEN Bearer (e não cookies de sessão), não habilitamos
 * "supports_credentials" — o que nos permite manter a configuração simples e
 * segura para o MVP. Em produção, restrinja "allowed_origins" aos domínios reais.
 */
return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Para o desafio/MVP liberamos qualquer origem (sem credenciais via cookie).
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
