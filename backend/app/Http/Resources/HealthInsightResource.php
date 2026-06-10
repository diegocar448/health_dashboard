<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\HealthInsight;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializa a interpretação da IA para a resposta da API.
 *
 * @mixin HealthInsight
 */
final class HealthInsightResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'summary'         => $this->summary,
            'wellness_score'  => $this->wellness_score,
            'recommendations' => $this->recommendations,
            'generated_by'    => [
                'provider' => $this->provider,
                'model'    => $this->model,
            ],
        ];
    }
}
