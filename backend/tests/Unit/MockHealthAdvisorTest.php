<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\BiomarkerData;
use App\Services\Ai\MockHealthAdvisor;
use PHPUnit\Framework\TestCase;

/**
 * Testa a lógica determinística de pontuação do conselheiro mock,
 * isoladamente (sem framework/banco).
 */
final class MockHealthAdvisorTest extends TestCase
{
    public function test_biomarcadores_saudaveis_geram_pontuacao_alta(): void
    {
        $advisor = new MockHealthAdvisor();

        $result = $advisor->interpret(new BiomarkerData(
            sleepHours: 8.0,
            glucoseMgDl: 90,
            hrvMs: 65,
        ));

        $this->assertSame(100, $result->wellnessScore);
        $this->assertCount(3, $result->recommendations);
    }

    public function test_biomarcadores_ruins_reduzem_a_pontuacao(): void
    {
        $advisor = new MockHealthAdvisor();

        $result = $advisor->interpret(new BiomarkerData(
            sleepHours: 4.0,   // -25
            glucoseMgDl: 140,  // -30
            hrvMs: 20,         // -25
        ));

        $this->assertLessThanOrEqual(40, $result->wellnessScore);
    }
}
