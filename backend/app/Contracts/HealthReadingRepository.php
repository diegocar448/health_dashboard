<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\HealthInsightResult;
use App\Models\HealthInsight;
use App\Models\HealthReading;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Abstração de acesso a dados das leituras de saúde.
 *
 * A camada Repository isola as queries do Eloquent do restante da aplicação.
 * Os Services falam com esta interface; se um dia o armazenamento mudar, só a
 * implementação muda. Todos os métodos são escopados por usuário, reforçando
 * o controle de acesso no nível de dados (OWASP A01).
 */
interface HealthReadingRepository
{
    /**
     * Persiste uma nova leitura para o usuário.
     *
     * @param array{sleep_hours: float, glucose_mg_dl: int, hrv_ms: int, recorded_at?: mixed} $attributes
     */
    public function create(User $user, array $attributes): HealthReading;

    /**
     * Persiste a interpretação da IA associada a uma leitura.
     */
    public function saveInsight(HealthReading $reading, HealthInsightResult $result): HealthInsight;

    /**
     * Histórico de leituras do usuário (mais recentes primeiro), já com a
     * interpretação carregada (eager loading) para evitar N+1.
     *
     * @return Collection<int, HealthReading>
     */
    public function historyForUser(User $user, int $limit = 30): Collection;

    /**
     * Busca uma leitura específica garantindo que pertença ao usuário.
     * Retorna null se não existir ou for de outro usuário (sem vazar 403/404
     * que revele a existência de recursos alheios).
     */
    public function findForUser(User $user, int $readingId): ?HealthReading;
}
