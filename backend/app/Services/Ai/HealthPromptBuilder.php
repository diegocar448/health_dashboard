<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\DTOs\BiomarkerData;

/**
 * Responsável ÚNICO por transformar dados de domínio em prompts para a IA.
 *
 * Isolar a engenharia de prompt aqui (em vez de espalhar strings pelo advisor)
 * facilita iterar no texto sem tocar na lógica de transporte HTTP, e mantém o
 * advisor enxuto. As instruções pedem explicitamente JSON puro, o que torna o
 * parsing determinístico e independente de recursos beta do provedor.
 */
final class HealthPromptBuilder
{
    /**
     * Prompt de sistema comum: define papel, tom e — crucialmente — exige
     * resposta apenas em JSON, sem texto antes ou depois.
     */
    private const SYSTEM = <<<'TXT'
        Você é um assistente de saúde preventiva. Interpreta biomarcadores
        básicos e sugere hábitos diários práticos, em português do Brasil.
        Você NÃO é um médico e NÃO faz diagnósticos; foque em hábitos e em
        recomendar procurar um profissional quando os valores forem
        preocupantes.

        REGRAS DE SAÍDA (obrigatórias):
        - Responda EXCLUSIVAMENTE com um objeto JSON válido.
        - Não inclua texto, comentários ou markdown fora do JSON.
        - Use exatamente as chaves especificadas pelo usuário.
        TXT;

    public function systemPrompt(): string
    {
        return self::SYSTEM;
    }

    /**
     * Monta o prompt de interpretação de uma única leitura.
     */
    public function interpretationPrompt(BiomarkerData $data): string
    {
        return <<<TXT
            Analise os seguintes biomarcadores de um usuário:
            - Horas de sono: {$data->sleepHours} h
            - Glicose: {$data->glucoseMgDl} mg/dL
            - HRV (variabilidade da frequência cardíaca): {$data->hrvMs} ms

            Devolva um JSON com EXATAMENTE esta estrutura:
            {
              "summary": "string — 1 a 2 frases resumindo o estado geral",
              "wellness_score": número inteiro de 0 a 100,
              "recommendations": [
                {"title": "string curta", "description": "string acionável",
                 "category": "sleep|nutrition|activity|stress|general"}
              ]
            }

            A lista "recommendations" deve conter EXATAMENTE 3 itens,
            priorizando o biomarcador mais fora do ideal.
            TXT;
    }

    /**
     * Monta o prompt de análise de tendências a partir do histórico.
     *
     * @param list<BiomarkerData> $history Da leitura mais recente para a mais antiga.
     */
    public function trendPrompt(array $history): string
    {
        $lines = [];
        foreach ($history as $i => $reading) {
            $position = $i === 0 ? 'mais recente' : "#" . ($i + 1);
            $lines[] = "- ({$position}) sono {$reading->sleepHours}h, "
                . "glicose {$reading->glucoseMgDl} mg/dL, HRV {$reading->hrvMs} ms";
        }
        $series = implode("\n", $lines);

        return <<<TXT
            Aqui está o histórico recente de biomarcadores de um usuário
            (do mais recente ao mais antigo):
            {$series}

            Identifique tendências e anomalias relevantes ao longo do tempo.
            Devolva um JSON com EXATAMENTE esta estrutura:
            {
              "overview": "string — visão geral da evolução, 1 a 2 frases",
              "signals": [
                {"metric": "sleep_hours|glucose_mg_dl|hrv_ms",
                 "direction": "rising|falling|stable",
                 "note": "string curta explicando"}
              ],
              "alerts": ["string — anomalias que merecem atenção"]
            }

            Inclua um "signal" para cada um dos três biomarcadores.
            "alerts" pode ser uma lista vazia se nada for preocupante.
            TXT;
    }
}
