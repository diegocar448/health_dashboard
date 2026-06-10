<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de leituras de biomarcadores informadas pelo usuário.
 *
 * Cada linha é um "snapshot" de saúde: horas de sono, glicose e HRV em um
 * dado momento. O histórico dessas leituras alimenta tanto o dashboard quanto
 * a análise de tendências/anomalias (feature diferencial).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_readings', function (Blueprint $table): void {
            $table->id();

            // Dono da leitura. Em cascata: apagar o usuário remove suas leituras.
            // Escopo por usuário é a base do controle de acesso (OWASP A01).
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Horas de sono na última noite (ex.: 7.5). Faixa plausível: 0–24.
            $table->decimal('sleep_hours', 4, 1);

            // Glicemia em mg/dL (ex.: 95). Inteiro sem sinal cobre a faixa clínica.
            $table->unsignedSmallInteger('glucose_mg_dl');

            // Variabilidade da frequência cardíaca (HRV) em milissegundos (ex.: 45).
            $table->unsignedSmallInteger('hrv_ms');

            // Momento em que a medição foi tomada (pode diferir do created_at).
            $table->timestamp('recorded_at')->useCurrent();

            $table->timestamps();

            // Índice para consultas de histórico por usuário ordenadas por data
            // (usado pelo dashboard e pela análise de tendências).
            $table->index(['user_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_readings');
    }
};
