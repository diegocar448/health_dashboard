<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\BiomarkerData;
use App\DTOs\HealthInsightResult;
use App\DTOs\TrendAnalysisResult;

/**
 * Abstração da "IA conselheira de saúde".
 *
 * Esta é a fronteira de Inversão de Dependência (o "D" de SOLID): os Services
 * dependem desta interface, NÃO de uma implementação concreta. Trocar Anthropic
 * por outro provedor, ou usar o mock determinístico em testes, é só uma questão
 * de binding no container — nenhum Service precisa mudar.
 */
interface AiHealthAdvisor
{
    /**
     * Interpreta uma leitura de biomarcadores e devolve resumo +
     * recomendações de hábitos.
     */
    public function interpret(BiomarkerData $data): HealthInsightResult;

    /**
     * Analisa o histórico recente (mais recente primeiro) em busca de
     * tendências e anomalias.
     *
     * @param list<BiomarkerData> $history Da leitura mais recente para a mais antiga.
     */
    public function detectTrends(array $history): TrendAnalysisResult;
}
