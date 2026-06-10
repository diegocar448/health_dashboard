<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\HealthReading;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializa uma leitura de biomarcadores (com seu insight, quando carregado).
 *
 * Usar Resources mantém a resposta da API estável e desacoplada do schema do
 * banco: mudanças internas não vazam para os clientes sem querer.
 *
 * @mixin HealthReading
 */
final class HealthReadingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'biomarkers'    => [
                'sleep_hours'   => $this->sleep_hours,
                'glucose_mg_dl' => $this->glucose_mg_dl,
                'hrv_ms'        => $this->hrv_ms,
            ],
            'recorded_at'   => $this->recorded_at?->toIso8601String(),
            // O insight só é incluído quando a relação foi carregada (whenLoaded
            // evita disparar query extra e mantém o payload coerente).
            'insight'       => HealthInsightResource::make($this->whenLoaded('insight')),
            'created_at'    => $this->created_at?->toIso8601String(),
        ];
    }
}
