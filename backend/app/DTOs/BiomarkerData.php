<?php

declare(strict_types=1);

namespace App\DTOs;

use Carbon\CarbonInterface;

/**
 * Objeto de transferência de dados (DTO) imutável dos biomarcadores.
 *
 * Por que um DTO e não um array solto? Tipagem forte e imutabilidade
 * (`readonly`) tornam o fluxo entre camadas explícito e seguro: a partir do
 * momento em que os dados são validados no Controller, eles trafegam como um
 * objeto bem definido até o Service e a IA — sem chaves mágicas de array.
 */
final readonly class BiomarkerData
{
    public function __construct(
        public float $sleepHours,
        public int $glucoseMgDl,
        public int $hrvMs,
        public ?CarbonInterface $recordedAt = null,
    ) {
    }

    /**
     * Cria o DTO a partir de dados já validados (ex.: FormRequest::validated()).
     *
     * @param array{sleep_hours: float|int|string, glucose_mg_dl: int|string, hrv_ms: int|string, recorded_at?: CarbonInterface|null} $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            sleepHours: (float) $data['sleep_hours'],
            glucoseMgDl: (int) $data['glucose_mg_dl'],
            hrvMs: (int) $data['hrv_ms'],
            recordedAt: $data['recorded_at'] ?? null,
        );
    }

    /**
     * Representação em array (usada para montar o prompt da IA e logs).
     *
     * @return array{sleep_hours: float, glucose_mg_dl: int, hrv_ms: int}
     */
    public function toArray(): array
    {
        return [
            'sleep_hours'   => $this->sleepHours,
            'glucose_mg_dl' => $this->glucoseMgDl,
            'hrv_ms'        => $this->hrvMs,
        ];
    }
}
