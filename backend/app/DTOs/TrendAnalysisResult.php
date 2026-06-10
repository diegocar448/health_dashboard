<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Resultado da análise de tendências e anomalias (feature diferencial).
 *
 * A IA recebe o histórico recente de leituras e devolve:
 *   - overview: narrativa geral da evolução;
 *   - signals: direção de cada biomarcador (subindo/caindo/estável);
 *   - alerts: anomalias dignas de atenção (ex.: "HRV em queda há 3 dias").
 */
final readonly class TrendAnalysisResult
{
    /**
     * @param list<TrendSignal> $signals
     * @param list<string>      $alerts
     */
    public function __construct(
        public string $overview,
        public array $signals,
        public array $alerts,
        public string $provider,
        public string $model,
    ) {
    }
}
