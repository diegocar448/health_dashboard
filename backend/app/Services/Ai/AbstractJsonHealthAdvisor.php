<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiHealthAdvisor;
use App\DTOs\BiomarkerData;
use App\DTOs\HealthInsightResult;
use App\DTOs\Recommendation;
use App\DTOs\TrendAnalysisResult;
use App\DTOs\TrendSignal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * Base comum aos conselheiros que conversam com um LLM via HTTP e esperam a
 * resposta em JSON (Anthropic, Gemini, …).
 *
 * Toda a lógica que NÃO depende do provedor mora aqui: montar os DTOs a partir
 * do JSON, fatiar recomendações em 3, decodificar a resposta tolerando texto
 * ao redor. Cada provedor concreto só precisa dizer (1) seu nome e (2) como
 * fazer a chamada HTTP e devolver o texto cru — princípio DRY + Template Method.
 *
 * Sem fallback: se o provedor falhar (timeout, erro HTTP, JSON inválido) a
 * exceção sobe e o erro fica visível. O modo "mock" é um provedor à parte,
 * selecionado explicitamente via LLM_PROVIDER (usado em testes), nunca um
 * mascaramento silencioso de falhas da IA real.
 *
 * Resiliência sem mascarar: erros TRANSITÓRIOS (sobrecarga 503, rate limit
 * momentâneo 429, 5xx, falha de conexão) são RE-TENTADOS com backoff via
 * {@see pendingRequest()}. Erros definitivos (400/401/403/404) sobem na hora.
 */
abstract class AbstractJsonHealthAdvisor implements AiHealthAdvisor
{
    /**
     * @param array<string, mixed> $config Bloco de config do provedor (config/llm.php).
     */
    public function __construct(
        protected readonly HttpFactory $http,
        protected readonly HealthPromptBuilder $prompts,
        protected readonly array $config,
        protected readonly int $timeout,
    ) {
    }

    /**
     * POST JSON ao provedor, com timeout, RETRY de erros transitórios e
     * conversão de falhas em RuntimeException com mensagem amigável.
     *
     * Centraliza aqui a resiliência para Anthropic e Gemini herdarem:
     * - 3 tentativas, backoff progressivo (600ms, 1200ms).
     * - Re-tenta só o transitório: falha de conexão e status 429/500/502/503/504
     *   (sobrecarga/rate-limit momentâneo). Erros definitivos (400/401/403/404)
     *   NÃO são re-tentados — insistir não muda um pedido inválido/sem permissão.
     * - `throw: true` é necessário para que o status HTTP vire exceção e dispare
     *   o retry; capturamos a exceção final e a reembrulhamos com a mensagem
     *   "Provider API HTTP xxx: …" (o que a subclasse antes fazia manualmente).
     *
     * Em sucesso, devolve a Response (a subclasse só extrai o texto).
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>  $body
     *
     * @throws RuntimeException em erro definitivo ou após esgotar as tentativas.
     */
    protected function postJson(string $url, array $headers, array $body): Response
    {
        $label = ucfirst($this->providerName());

        try {
            return $this->http
                ->timeout($this->timeout)
                ->withHeaders($headers)
                ->retry(3, fn (int $attempt): int => $attempt * 600, function (Throwable $e): bool {
                    if ($e instanceof ConnectionException) {
                        return true; // DNS/timeout/reset — vale re-tentar.
                    }
                    if ($e instanceof RequestException && $e->response !== null) {
                        return in_array($e->response->status(), [429, 500, 502, 503, 504], true);
                    }
                    return false;
                })
                ->post($url, $body);
        } catch (RequestException $e) {
            // Esgotou as tentativas (transitório) ou erro definitivo (4xx).
            $status = $e->response?->status() ?? 0;
            throw new RuntimeException(
                "{$label} API HTTP {$status}: " . ($e->response?->body() ?? $e->getMessage()),
                previous: $e,
            );
        } catch (ConnectionException $e) {
            throw new RuntimeException(
                "{$label} indisponível (falha de conexão): {$e->getMessage()}",
                previous: $e,
            );
        }
    }

    public function interpret(BiomarkerData $data): HealthInsightResult
    {
        $json = $this->decodeJson(
            $this->requestCompletion($this->prompts->interpretationPrompt($data)),
        );

        return new HealthInsightResult(
            summary: (string) ($json['summary'] ?? ''),
            wellnessScore: isset($json['wellness_score']) ? (int) $json['wellness_score'] : null,
            recommendations: array_map(
                static fn (array $r): Recommendation => Recommendation::fromArray($r),
                array_slice($json['recommendations'] ?? [], 0, 3),
            ),
            provider: $this->providerName(),
            model: (string) $this->config['model'],
        );
    }

    public function detectTrends(array $history): TrendAnalysisResult
    {
        $json = $this->decodeJson(
            $this->requestCompletion($this->prompts->trendPrompt($history)),
        );

        return new TrendAnalysisResult(
            overview: (string) ($json['overview'] ?? ''),
            signals: array_map(
                static fn (array $s): TrendSignal => TrendSignal::fromArray($s),
                $json['signals'] ?? [],
            ),
            alerts: array_values(array_map('strval', $json['alerts'] ?? [])),
            provider: $this->providerName(),
            model: (string) $this->config['model'],
        );
    }

    /** Nome do provedor, registrado em `generated_by` (ex.: "anthropic", "gemini"). */
    abstract protected function providerName(): string;

    /**
     * Faz a chamada HTTP ao provedor e devolve o TEXTO cru da resposta — que,
     * por instrução do prompt, deve conter o objeto JSON pedido.
     *
     * @throws RuntimeException em falha de configuração, rede ou HTTP.
     */
    abstract protected function requestCompletion(string $userPrompt): string;

    /**
     * Decodifica o JSON retornado pelo modelo, tolerando texto extra ao redor
     * (extrai do primeiro "{" ao último "}").
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException se não houver JSON válido.
     */
    protected function decodeJson(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end < $start) {
            throw new RuntimeException('Resposta da IA sem JSON reconhecível.');
        }

        $payload = substr($text, $start, $end - $start + 1);
        $decoded = json_decode($payload, true);

        if (!is_array($decoded)) {
            throw new RuntimeException('JSON da IA inválido.');
        }

        return $decoded;
    }
}
