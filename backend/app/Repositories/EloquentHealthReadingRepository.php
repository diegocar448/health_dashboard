<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\HealthReadingRepository;
use App\DTOs\HealthInsightResult;
use App\Models\HealthInsight;
use App\Models\HealthReading;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Implementação Eloquent do repositório de leituras de saúde.
 *
 * Única responsabilidade: traduzir intenções de domínio em queries. Não há
 * regra de negócio aqui — apenas persistência e recuperação.
 */
final class EloquentHealthReadingRepository implements HealthReadingRepository
{
    public function create(User $user, array $attributes): HealthReading
    {
        // Cria a leitura já vinculada ao usuário (relação => escopo de acesso).
        return $user->healthReadings()->create($attributes);
    }

    public function saveInsight(HealthReading $reading, HealthInsightResult $result): HealthInsight
    {
        // updateOrCreate torna a operação idempotente: reprocessar a IA para a
        // mesma leitura atualiza o insight em vez de duplicar.
        return $reading->insight()->updateOrCreate(
            ['health_reading_id' => $reading->id],
            [
                'summary'         => $result->summary,
                'wellness_score'  => $result->wellnessScore,
                'recommendations' => $result->recommendationsToArray(),
                'provider'        => $result->provider,
                'model'           => $result->model,
            ],
        );
    }

    public function historyForUser(User $user, int $limit = 30): Collection
    {
        return $user->healthReadings()
            ->with('insight')          // eager loading evita N+1
            ->latest('recorded_at')
            ->limit($limit)
            ->get();
    }

    public function findForUser(User $user, int $readingId): ?HealthReading
    {
        // O filtro por user_id (via relação) garante que um usuário jamais
        // acesse a leitura de outro, mesmo conhecendo o ID (IDOR — OWASP A01).
        return $user->healthReadings()
            ->with('insight')
            ->whereKey($readingId)
            ->first();
    }
}
