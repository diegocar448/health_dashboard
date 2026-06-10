<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HealthReading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Teste essencial da API: registrar uma leitura deve persistir os dados e
 * devolver a interpretação da IA (mock) com exatamente 3 recomendações.
 * Cobre também controle de acesso (IDOR) e validação de entrada.
 */
final class HealthReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrar_leitura_persiste_e_retorna_insight_com_3_recomendacoes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/readings', [
            'sleep_hours' => 5.0,
            'glucose_mg_dl' => 140,
            'hrv_ms' => 28,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.biomarkers.glucose_mg_dl', 140)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'biomarkers' => ['sleep_hours', 'glucose_mg_dl', 'hrv_ms'],
                    'insight' => ['summary', 'wellness_score', 'recommendations', 'generated_by'],
                ],
            ]);

        // A IA (mock) deve devolver exatamente 3 recomendações de hábitos.
        $this->assertCount(3, $response->json('data.insight.recommendations'));

        $this->assertDatabaseHas('health_readings', ['glucose_mg_dl' => 140]);
        $this->assertDatabaseCount('health_insights', 1);
    }

    public function test_validacao_rejeita_dados_fora_da_faixa(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/readings', [
            'sleep_hours' => 99,      // > 24
            'glucose_mg_dl' => -5,    // < 20
            'hrv_ms' => 0,            // < 1
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['sleep_hours', 'glucose_mg_dl', 'hrv_ms']);
    }

    public function test_usuario_nao_acessa_leitura_de_outro_usuario(): void
    {
        $dono = User::factory()->create();
        $leitura = HealthReading::factory()->for($dono)->create();

        // Autentica como OUTRO usuário e tenta acessar a leitura alheia.
        Sanctum::actingAs(User::factory()->create());

        // 404 (não 403): não revela que o recurso existe (anti-enumeração / IDOR).
        $this->getJson("/api/readings/{$leitura->id}")->assertNotFound();
    }

    public function test_historico_lista_apenas_leituras_do_proprio_usuario(): void
    {
        $user = User::factory()->create();
        HealthReading::factory()->count(3)->for($user)->create();
        // "Ruído" de outro usuário que NÃO deve aparecer.
        HealthReading::factory()->count(2)->for(User::factory()->create())->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/readings')
            ->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
