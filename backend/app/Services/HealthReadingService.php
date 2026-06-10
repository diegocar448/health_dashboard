<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AiHealthAdvisor;
use App\Contracts\HealthReadingRepository;
use App\DTOs\BiomarkerData;
use App\Models\HealthReading;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de negócio das leituras de saúde.
 *
 * É AQUI que mora a orquestração (não no Controller): persistir a leitura,
 * pedir a interpretação à IA e salvar o resultado — tudo numa transação para
 * manter a consistência (leitura e insight nascem juntos ou não nascem).
 *
 * Depende apenas de abstrações (repositório e advisor de IA), respeitando o
 * princípio da Inversão de Dependência.
 */
final readonly class HealthReadingService
{
    public function __construct(
        private HealthReadingRepository $repository,
        private AiHealthAdvisor $advisor,
    ) {
    }

    /**
     * Registra uma leitura, gera a interpretação por IA e devolve a leitura
     * já com o insight carregado.
     */
    public function record(User $user, BiomarkerData $data): HealthReading
    {
        return DB::transaction(function () use ($user, $data): HealthReading {
            $reading = $this->repository->create($user, [
                'sleep_hours'   => $data->sleepHours,
                'glucose_mg_dl' => $data->glucoseMgDl,
                'hrv_ms'        => $data->hrvMs,
                'recorded_at'   => $data->recordedAt ?? now(),
            ]);

            // Chamada à IA: interpreta os biomarcadores recém-registrados.
            $insight = $this->advisor->interpret($data);
            $this->repository->saveInsight($reading, $insight);

            // Recarrega a relação para o recurso devolver o insight atualizado.
            return $reading->load('insight');
        });
    }

    /**
     * Histórico de leituras do usuário (mais recentes primeiro).
     *
     * @return Collection<int, HealthReading>
     */
    public function history(User $user, int $limit = 30): Collection
    {
        return $this->repository->historyForUser($user, $limit);
    }

    /**
     * Busca uma leitura específica do usuário (ou null).
     */
    public function find(User $user, int $readingId): ?HealthReading
    {
        return $this->repository->findForUser($user, $readingId);
    }
}
