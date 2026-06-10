<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TrendAnalysisResource;
use App\Services\TrendAnalysisService;
use Illuminate\Http\Request;

/**
 * Endpoint da feature diferencial: análise de tendências e anomalias por IA.
 */
final class TrendController extends Controller
{
    public function __construct(
        private readonly TrendAnalysisService $service,
    ) {
    }

    /**
     * GET /api/trends — interpreta o histórico recente do usuário.
     */
    public function index(Request $request): TrendAnalysisResource
    {
        $result = $this->service->analyze($request->user());

        return TrendAnalysisResource::make($result);
    }
}
