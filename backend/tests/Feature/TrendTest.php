<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HealthReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Testa a feature diferencial: a análise de tendências detecta a queda
 * consecutiva de HRV e devolve a estrutura esperada.
 */
final class TrendTest extends TestCase
{
    use RefreshDatabase;

    public function test_analise_de_tendencias_detecta_queda_de_hrv(): void
    {
        $user = User::factory()->create();

        // HRV decrescente nas leituras mais recentes (60 -> 50 -> 40).
        $hrvs = [40, 50, 60]; // serão ordenadas por recorded_at desc
        foreach ($hrvs as $i => $hrv) {
            HealthReading::factory()->for($user)->create([
                'hrv_ms' => $hrv,
                'recorded_at' => now()->subDays($i),
            ]);
        }

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/trends');

        $response->assertOk()->assertJsonStructure([
            'data' => ['overview', 'signals', 'alerts', 'generated_by'],
        ]);

        // O mock deve sinalizar queda de HRV em 3 leituras seguidas.
        $alerts = implode(' ', $response->json('data.alerts'));
        $this->assertStringContainsString('HRV', $alerts);
    }
}
