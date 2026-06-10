<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adiciona cabeçalhos de segurança a todas as respostas da API.
 *
 * Defesa em profundidade (OWASP A05 — Security Misconfiguration): mesmo que o
 * nginx já envie alguns headers, garantimos no nível da aplicação. Reduz
 * superfícies de clickjacking, MIME sniffing e vazamento de referer.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options'   => 'nosniff',
            'X-Frame-Options'          => 'DENY',
            'Referrer-Policy'          => 'no-referrer',
            // API JSON não deve ser embutida/renderizada; CSP mínima restritiva.
            'Content-Security-Policy'  => "default-src 'none'; frame-ancestors 'none'",
            'X-XSS-Protection'         => '0',
        ];

        foreach ($headers as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }
}
