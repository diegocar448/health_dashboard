<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AiHealthAdvisor;
use App\Contracts\HealthReadingRepository;
use App\DTOs\BiomarkerData;
use App\DTOs\TrendAnalysisResult;
use App\Models\HealthReading;
use App\Models\User;

/**
 * Feature diferencial: análise de tendências e anomalias.
 *
 * Pega o histórico recente do usuário, converte para DTOs e delega à IA a
 * detecção de padrões ao longo do tempo (ex.: "HRV em queda há 3 dias").
 * A IA atua como parte ativa da experiência: não só descreve um ponto isolado,
 * mas interpreta a evolução e gera alertas contextuais.
 */
final readonly class TrendAnalysisService
{
    public function __construct(
        private HealthReadingRepository $repository,
        private AiHealthAdvisor $advisor,
    ) {
    }

    /**
     * Analisa as últimas N leituras do usuário.
     */
    public function analyze(User $user, int $limit = 14): TrendAnalysisResult
    {
        $history = $this->repository
            ->historyForUser($user, $limit)
            ->map(static fn (HealthReading $r): BiomarkerData => new BiomarkerData(
                sleepHours: $r->sleep_hours,
                glucoseMgDl: $r->glucose_mg_dl,
                hrvMs: $r->hrv_ms,
                recordedAt: $r->recorded_at,
            ))
            ->values()
            ->all();

        return $this->advisor->detectTrends($history);
    }
}
