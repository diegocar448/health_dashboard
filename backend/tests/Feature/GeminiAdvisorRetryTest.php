<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\BiomarkerData;
use App\Services\Ai\GeminiHealthAdvisor;
use App\Services\Ai\HealthPromptBuilder;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/**
 * Resiliência do driver Gemini (vale também para o Anthropic, mesma base):
 * erros TRANSITÓRIOS (503/429) são re-tentados com backoff e o pedido tem
 * sucesso; erros DEFINITIVOS (400) sobem na hora, sem re-tentar. Sem fallback
 * para o mock — IA real com tolerância a instabilidade momentânea.
 *
 * Usa Http::fake() para simular as respostas, sem rede de verdade.
 */
final class GeminiAdvisorRetryTest extends TestCase
{
    private function advisor(): GeminiHealthAdvisor
    {
        return new GeminiHealthAdvisor(
            app(HttpFactory::class),
            new HealthPromptBuilder(),
            [
                'api_key' => 'test-key',
                'base_url' => 'https://gemini.test',
                'model' => 'gemini-2.5-flash',
                'max_tokens' => 1024,
                'thinking_budget' => 0,
            ],
            5,
        );
    }

    /** Corpo de sucesso no formato do generateContent. */
    private function successBody(): array
    {
        return [
            'candidates' => [[
                'content' => ['parts' => [[
                    'text' => json_encode([
                        'summary' => 'tudo ok',
                        'wellness_score' => 82,
                        'recommendations' => [
                            ['title' => 'Dormir', 'description' => 'mais cedo', 'category' => 'sleep'],
                        ],
                    ]),
                ]]],
            ]],
        ];
    }

    public function test_retenta_apos_503_transitorio_e_tem_sucesso(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push(['error' => ['message' => 'overloaded']], 503)
                ->push(['error' => ['message' => 'overloaded']], 503)
                ->push($this->successBody(), 200),
        ]);

        $result = $this->advisor()->interpret(new BiomarkerData(7.0, 90, 60));

        $this->assertSame('gemini', $result->provider);
        $this->assertSame(82, $result->wellnessScore);
        // 2 falhas transitórias + 1 sucesso = 3 chamadas.
        Http::assertSentCount(3);
    }

    public function test_nao_retenta_em_erro_definitivo_400(): void
    {
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'bad request']], 400),
        ]);

        try {
            $this->advisor()->interpret(new BiomarkerData(7.0, 90, 60));
            $this->fail('Esperava RuntimeException em HTTP 400.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('HTTP 400', $e->getMessage());
        }

        // Erro definitivo não é re-tentado: uma única chamada.
        Http::assertSentCount(1);
    }
}
