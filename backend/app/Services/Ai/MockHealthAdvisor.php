<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiHealthAdvisor;
use App\DTOs\BiomarkerData;
use App\DTOs\HealthInsightResult;
use App\DTOs\Recommendation;
use App\DTOs\TrendAnalysisResult;
use App\DTOs\TrendSignal;

/**
 * Implementação determinística (sem rede) do conselheiro de saúde.
 *
 * Serve a dois propósitos:
 *   1. Fallback quando não há ANTHROPIC_API_KEY ou a API falha — a aplicação
 *      nunca fica "muda".
 *   2. Tornar os testes rápidos e estáveis, sem depender de serviço externo.
 *
 * A lógica usa faixas de referência simples (não é aconselhamento médico).
 */
final class MockHealthAdvisor implements AiHealthAdvisor
{
    private const PROVIDER = 'mock';
    private const MODEL = 'rule-based-mock';

    public function interpret(BiomarkerData $data): HealthInsightResult
    {
        $score = $this->wellnessScore($data);

        $summary = sprintf(
            'Com %.1f h de sono, glicose de %d mg/dL e HRV de %d ms, '
            . 'seu índice de bem-estar estimado é %d/100. %s',
            $data->sleepHours,
            $data->glucoseMgDl,
            $data->hrvMs,
            $score,
            $this->headline($score),
        );

        return new HealthInsightResult(
            summary: $summary,
            wellnessScore: $score,
            recommendations: $this->recommendations($data),
            provider: self::PROVIDER,
            model: self::MODEL,
        );
    }

    public function detectTrends(array $history): TrendAnalysisResult
    {
        // Sem histórico suficiente para comparar.
        if (count($history) < 2) {
            return new TrendAnalysisResult(
                overview: 'Ainda não há histórico suficiente para detectar tendências. '
                    . 'Registre mais leituras ao longo dos dias.',
                signals: [],
                alerts: [],
                provider: self::PROVIDER,
                model: self::MODEL,
            );
        }

        $latest = $history[0];
        $previous = $history[1];

        $signals = [
            $this->signal('sleep_hours', $previous->sleepHours, $latest->sleepHours, 'sono'),
            $this->signal('glucose_mg_dl', $previous->glucoseMgDl, $latest->glucoseMgDl, 'glicose'),
            $this->signal('hrv_ms', $previous->hrvMs, $latest->hrvMs, 'HRV'),
        ];

        return new TrendAnalysisResult(
            overview: 'Comparação entre as duas leituras mais recentes do seu histórico.',
            signals: $signals,
            alerts: $this->alerts($history),
            provider: self::PROVIDER,
            model: self::MODEL,
        );
    }

    // ---------------------------------------------------------------------
    // Regras internas (privadas) — coesão alta, sem efeitos colaterais.
    // ---------------------------------------------------------------------

    private function wellnessScore(BiomarkerData $d): int
    {
        $score = 100;

        // Sono: ideal 7–9h.
        if ($d->sleepHours < 6 || $d->sleepHours > 10) {
            $score -= 25;
        } elseif ($d->sleepHours < 7 || $d->sleepHours > 9) {
            $score -= 10;
        }

        // Glicose (jejum): normal 70–99; alterada 100–125; alta ≥126; baixa <70.
        if ($d->glucoseMgDl >= 126 || $d->glucoseMgDl < 70) {
            $score -= 30;
        } elseif ($d->glucoseMgDl > 99) {
            $score -= 15;
        }

        // HRV: quanto maior, melhor (recuperação). <30 baixo; 30–50 moderado.
        if ($d->hrvMs < 30) {
            $score -= 25;
        } elseif ($d->hrvMs < 50) {
            $score -= 10;
        }

        return max(0, min(100, $score));
    }

    private function headline(int $score): string
    {
        return match (true) {
            $score >= 80 => 'Seus indicadores estão num bom patamar — mantenha a consistência.',
            $score >= 60 => 'Há espaço para pequenos ajustes nos hábitos.',
            default      => 'Vale priorizar mudanças de hábito e considerar avaliação profissional.',
        };
    }

    /**
     * @return list<Recommendation>
     */
    private function recommendations(BiomarkerData $d): array
    {
        $recs = [];

        $recs[] = $d->sleepHours < 7
            ? new Recommendation('Durma mais cedo', 'Antecipe o horário de dormir em 30 min para se aproximar de 7–9 h.', 'sleep')
            : new Recommendation('Mantenha a rotina de sono', 'Preserve horários regulares de dormir e acordar, mesmo nos fins de semana.', 'sleep');

        $recs[] = $d->glucoseMgDl > 99
            ? new Recommendation('Reduza açúcares rápidos', 'Prefira carboidratos integrais e adicione fibras às refeições para estabilizar a glicose.', 'nutrition')
            : new Recommendation('Hidrate-se ao acordar', 'Comece o dia com água; boa hidratação ajuda no controle glicêmico.', 'nutrition');

        $recs[] = $d->hrvMs < 50
            ? new Recommendation('Faça respiração guiada', '5 minutos de respiração lenta (4s inspira, 6s expira) ajudam a elevar o HRV.', 'stress')
            : new Recommendation('Mexa-se com leveza', 'Inclua uma caminhada de 20–30 min para sustentar uma boa recuperação cardíaca.', 'activity');

        return $recs;
    }

    private function signal(string $metric, float $prev, float $curr, string $label): TrendSignal
    {
        $delta = $curr - $prev;
        $direction = match (true) {
            abs($delta) < 0.001 => 'stable',
            $delta > 0          => 'rising',
            default             => 'falling',
        };

        $note = $direction === 'stable'
            ? ucfirst($label) . ' estável em relação à leitura anterior.'
            : sprintf('%s %s (%+.1f).', ucfirst($label), $direction === 'rising' ? 'subiu' : 'caiu', $delta);

        return new TrendSignal($metric, $direction, $note);
    }

    /**
     * Detecta anomalias simples ao longo do histórico.
     *
     * @param list<BiomarkerData> $history
     * @return list<string>
     */
    private function alerts(array $history): array
    {
        $alerts = [];

        // HRV em queda em 3 leituras consecutivas (sinal clássico de fadiga).
        if (count($history) >= 3
            && $history[0]->hrvMs < $history[1]->hrvMs
            && $history[1]->hrvMs < $history[2]->hrvMs) {
            $alerts[] = 'Seu HRV caiu em 3 leituras seguidas — possível sinal de estresse ou fadiga acumulada.';
        }

        // Glicose mais recente em faixa alta.
        if ($history[0]->glucoseMgDl >= 126) {
            $alerts[] = 'Glicose elevada na leitura mais recente; considere avaliação profissional.';
        }

        // Sono insuficiente recorrente.
        $shortSleep = array_filter(
            array_slice($history, 0, 3),
            static fn (BiomarkerData $r): bool => $r->sleepHours < 6,
        );
        if (count($shortSleep) >= 2) {
            $alerts[] = 'Sono abaixo de 6 h em leituras recentes — priorize o descanso.';
        }

        return array_values($alerts);
    }
}
