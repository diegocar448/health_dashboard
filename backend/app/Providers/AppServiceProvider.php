<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\AiHealthAdvisor;
use App\Contracts\HealthReadingRepository;
use App\Repositories\EloquentHealthReadingRepository;
use App\Services\Ai\AnthropicHealthAdvisor;
use App\Services\Ai\GeminiHealthAdvisor;
use App\Services\Ai\HealthPromptBuilder;
use App\Services\Ai\MockHealthAdvisor;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

/**
 * Container de Injeção de Dependências da aplicação.
 *
 * Aqui ligamos as ABSTRAÇÕES (interfaces) às IMPLEMENTAÇÕES concretas. É o
 * ponto único onde se decide "quem" satisfaz cada contrato — trocar de provedor
 * de IA ou de mecanismo de persistência é uma mudança localizada neste arquivo.
 */
final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositório: a interface resolve para a implementação Eloquent.
        $this->app->bind(
            HealthReadingRepository::class,
            EloquentHealthReadingRepository::class,
        );

        // Conselheiro de IA: factory escolhe o driver conforme a configuração.
        $this->app->bind(AiHealthAdvisor::class, function ($app): AiHealthAdvisor {
            return $this->makeAdvisor($app);
        });
    }

    public function boot(): void
    {
        //
    }

    /**
     * Decide qual implementação de AiHealthAdvisor injetar conforme
     * `llm.provider`.
     *
     * Em "anthropic"/"gemini" a IA real é sempre usada: não há fallback para o
     * mock se faltar chave ou a chamada falhar — o erro sobe e fica visível. O
     * "mock" só entra quando selecionado explicitamente (ex.: nos testes, via
     * LLM_PROVIDER=mock no phpunit.xml).
     */
    private function makeAdvisor(Application $app): AiHealthAdvisor
    {
        $http = $app->make(HttpFactory::class);
        $prompts = $app->make(HealthPromptBuilder::class);
        $timeout = (int) config('llm.timeout', 30);
        $provider = (string) config('llm.provider', 'anthropic');

        return match ($provider) {
            'anthropic' => new AnthropicHealthAdvisor($http, $prompts, config('llm.anthropic'), $timeout),
            'gemini' => new GeminiHealthAdvisor($http, $prompts, config('llm.gemini'), $timeout),
            'mock' => $app->make(MockHealthAdvisor::class),
            default => throw new InvalidArgumentException(
                "LLM_PROVIDER inválido: '{$provider}'. Use 'anthropic', 'gemini' ou 'mock'.",
            ),
        };
    }
}
