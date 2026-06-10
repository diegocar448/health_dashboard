<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de interpretações geradas pela IA para cada leitura.
 *
 * Persistimos a saída da IA (resumo + recomendações) para:
 *   - não pagar/aguardar a IA novamente ao reabrir o dashboard;
 *   - manter rastreabilidade de qual provedor/modelo gerou o quê.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_insights', function (Blueprint $table): void {
            $table->id();

            // Relação 1:1 com a leitura que originou a análise.
            $table->foreignId('health_reading_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            // Resumo em linguagem natural da interpretação dos biomarcadores.
            $table->text('summary');

            // Pontuação geral de bem-estar (0–100) estimada pela IA. Opcional.
            $table->unsignedTinyInteger('wellness_score')->nullable();

            // Lista de recomendações [{title, description, category}] como JSON.
            $table->json('recommendations');

            // Rastreabilidade: provedor ("anthropic"/"mock") e modelo utilizados.
            $table->string('provider', 40);
            $table->string('model', 80);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_insights');
    }
};
