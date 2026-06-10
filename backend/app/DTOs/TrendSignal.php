<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Sinal de tendência para um biomarcador específico ao longo do histórico.
 *
 * Ex.: { metric: "hrv_ms", direction: "falling", note: "HRV caiu 3 dias seguidos" }.
 */
final readonly class TrendSignal
{
    public function __construct(
        public string $metric,
        /** rising | falling | stable */
        public string $direction,
        public string $note,
    ) {
    }

    /** @param array<string, mixed> $item */
    public static function fromArray(array $item): self
    {
        return new self(
            metric: (string) ($item['metric'] ?? 'general'),
            direction: (string) ($item['direction'] ?? 'stable'),
            note: (string) ($item['note'] ?? ''),
        );
    }

    /** @return array{metric: string, direction: string, note: string} */
    public function toArray(): array
    {
        return [
            'metric'    => $this->metric,
            'direction' => $this->direction,
            'note'      => $this->note,
        ];
    }
}
