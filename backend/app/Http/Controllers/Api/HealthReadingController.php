<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\DTOs\BiomarkerData;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreHealthReadingRequest;
use App\Http\Resources\HealthReadingResource;
use App\Services\HealthReadingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Endpoints REST das leituras de saúde.
 *
 * O Controller é "fino" (princípio de responsabilidade única): recebe a
 * requisição já validada, monta o DTO, delega ao Service e devolve o Resource.
 * Nenhuma regra de negócio ou query mora aqui.
 */
final class HealthReadingController extends Controller
{
    public function __construct(
        private readonly HealthReadingService $service,
    ) {
    }

    /**
     * POST /api/readings — registra uma leitura e dispara a interpretação por IA.
     */
    public function store(StoreHealthReadingRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = new BiomarkerData(
            sleepHours: (float) $validated['sleep_hours'],
            glucoseMgDl: (int) $validated['glucose_mg_dl'],
            hrvMs: (int) $validated['hrv_ms'],
            recordedAt: $request->date('recorded_at'),
        );

        $reading = $this->service->record($request->user(), $data);

        // 201 Created: verbo/URI semânticos e status HTTP adequado (REST).
        return HealthReadingResource::make($reading)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * GET /api/readings — histórico do usuário (dashboard).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $readings = $this->service->history($request->user());

        return HealthReadingResource::collection($readings);
    }

    /**
     * GET /api/readings/{id} — detalhe de uma leitura do usuário.
     */
    public function show(Request $request, int $id): HealthReadingResource
    {
        $reading = $this->service->find($request->user(), $id);

        // 404 quando não existe OU pertence a outro usuário (não revela qual).
        abort_if($reading === null, Response::HTTP_NOT_FOUND, 'Leitura não encontrada.');

        return HealthReadingResource::make($reading);
    }
}
