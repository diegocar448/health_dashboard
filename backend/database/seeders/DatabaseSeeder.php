<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\DTOs\BiomarkerData;
use App\Models\HealthReading;
use App\Models\User;
use App\Services\Ai\MockHealthAdvisor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Popula o banco com um usuário de demonstração e um histórico de leituras,
 * já com interpretações geradas (via mock determinístico) — assim o avaliador
 * abre o app e encontra dashboard e tendências preenchidos.
 *
 * Credenciais demo:  demo@health.test  /  password
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@health.test'],
            ['name' => 'Usuário Demo', 'password' => Hash::make('password')],
        );

        // Série de 7 dias com uma tendência proposital: HRV em queda nos
        // últimos dias (para a análise de anomalias ter algo a destacar).
        $series = [
            ['sleep' => 7.5, 'glucose' => 92,  'hrv' => 62],
            ['sleep' => 7.0, 'glucose' => 95,  'hrv' => 58],
            ['sleep' => 6.5, 'glucose' => 99,  'hrv' => 54],
            ['sleep' => 6.0, 'glucose' => 104, 'hrv' => 49],
            ['sleep' => 5.5, 'glucose' => 110, 'hrv' => 44],
            ['sleep' => 6.0, 'glucose' => 108, 'hrv' => 41],
            ['sleep' => 5.5, 'glucose' => 112, 'hrv' => 38], // leitura mais recente
        ];

        $advisor = app(MockHealthAdvisor::class);

        foreach ($series as $offset => $row) {
            // Datas decrescentes: o último item do array é "hoje".
            $daysAgo = count($series) - 1 - $offset;

            /** @var HealthReading $reading */
            $reading = $user->healthReadings()->create([
                'sleep_hours'   => $row['sleep'],
                'glucose_mg_dl' => $row['glucose'],
                'hrv_ms'        => $row['hrv'],
                'recorded_at'   => now()->subDays($daysAgo),
            ]);

            // Gera e salva a interpretação da IA (mock) para cada leitura.
            $result = $advisor->interpret(new BiomarkerData(
                sleepHours: $row['sleep'],
                glucoseMgDl: $row['glucose'],
                hrvMs: $row['hrv'],
            ));

            $reading->insight()->create([
                'summary'         => $result->summary,
                'wellness_score'  => $result->wellnessScore,
                'recommendations' => $result->recommendationsToArray(),
                'provider'        => $result->provider,
                'model'           => $result->model,
            ]);
        }
    }
}
