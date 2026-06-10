<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Força todas as requisições da API a serem tratadas como JSON.
 *
 * Por quê: o tratamento de erros do Laravel decide entre resposta JSON e
 * redirecionamento HTML com base em `Accept: application/json`. Numa API pura,
 * queremos SEMPRE JSON — para auth (401), validação (422) e erros — mesmo que o
 * cliente esqueça o header. Definir o Accept aqui garante respostas REST
 * consistentes e evita o 500 do redirecionamento para a rota "login".
 */
final class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
