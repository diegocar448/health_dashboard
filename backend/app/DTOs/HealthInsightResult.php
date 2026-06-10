<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Resultado da interpretação dos biomarcadores pela IA.
 *
 * Agrega o resumo textual, uma pontuação de bem-estar (0–100) e exatamente
 * a lista de recomendações de hábitos. Carrega também a proveniência
 * (provider/model) para rastreabilidade.
 */
final readonly class HealthInsightResult
{
    /**
     * @param list<Recommendation> $recommendations
     */
    public function __construct(
        public string $summary,
        public ?int $wellnessScore,
        public array $recommendations,
        public string $provider,
        public string $model,
    ) {
    }

    /**
     * Serializa as recomendações para persistência em coluna JSON.
     *
     * @return list<array{title: string, description: string, category: string}>
     */
    public function recommendationsToArray(): array
    {
        return array_map(
            static fn (Recommendation $r): array => $r->toArray(),
            $this->recommendations,
        );
    }
}
