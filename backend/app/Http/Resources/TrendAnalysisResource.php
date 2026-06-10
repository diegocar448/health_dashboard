<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\TrendAnalysisResult;
use App\DTOs\TrendSignal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Serializa o resultado da análise de tendências (DTO) para a API.
 *
 * @property TrendAnalysisResult $resource
 */
final class TrendAnalysisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TrendAnalysisResult $result */
        $result = $this->resource;

        return [
            'overview' => $result->overview,
            'signals'  => array_map(
                static fn (TrendSignal $s): array => $s->toArray(),
                $result->signals,
            ),
            'alerts'   => $result->alerts,
            'generated_by' => [
                'provider' => $result->provider,
                'model'    => $result->model,
            ],
        ];
    }
}
