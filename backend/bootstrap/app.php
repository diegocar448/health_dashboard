<?php

declare(strict_types=1);

use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Habilita as rotas da API sob o prefixo /api (grupo de middleware "api").
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Força tratamento JSON em toda a API (auth/validação/erros sempre JSON).
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);
        // Cabeçalhos de segurança em todas as respostas da API (defesa em profundidade).
        $middleware->api(append: [
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Respostas de erro sempre em JSON para chamadas /api/* (REST consistente).
        // O middleware ForceJsonResponse já garante o Accept correto; isto reforça.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
