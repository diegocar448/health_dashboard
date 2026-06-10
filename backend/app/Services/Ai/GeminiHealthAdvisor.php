<?php

declare(strict_types=1);

namespace App\Services\Ai;

use RuntimeException;

/**
 * Conselheiro de saúde apoiado pela API do Google Gemini.
 *
 * Integração via Generative Language API REST
 * (POST /v1beta/models/{model}:generateContent). Atraente para o MVP por ter
 * uma camada gratuita generosa — útil para testar IA real sem custo.
 *
 * Diferenças em relação à Anthropic, todas isoladas aqui:
 * - Autenticação por header `x-goog-api-key`.
 * - O prompt de sistema vai em `system_instruction`, separado de `contents`.
 * - `generationConfig.responseMimeType = application/json` força saída JSON,
 *   o que casa com a exigência do nosso prompt e torna o parsing robusto.
 *
 * A montagem de DTOs e o parsing moram em {@see AbstractJsonHealthAdvisor}.
 */
final class GeminiHealthAdvisor extends AbstractJsonHealthAdvisor
{
    protected function providerName(): string
    {
        return 'gemini';
    }

    /**
     * Chama o endpoint generateContent e devolve o texto concatenado das partes.
     */
    protected function requestCompletion(string $userPrompt): string
    {
        $apiKey = $this->config['api_key'] ?? null;
        if (empty($apiKey)) {
            // Sem chave não há como chamar a API — falha explícita (sem mock).
            throw new RuntimeException('GEMINI_API_KEY ausente.');
        }

        // O modelo faz parte da URL (ex.: .../models/gemini-2.0-flash:generateContent).
        $url = sprintf(
            '%s/v1beta/models/%s:generateContent',
            $this->config['base_url'],
            $this->config['model'],
        );

        $generationConfig = [
            // Força a resposta a ser JSON puro — alinhado ao prompt.
            'responseMimeType' => 'application/json',
            'maxOutputTokens'  => $this->config['max_tokens'],
        ];

        // Modelos 2.5 fazem "thinking" e podem gastar todos os maxOutputTokens
        // no raciocínio, deixando a resposta vazia. Desligamos (budget 0) para
        // saída JSON determinística. Budget -1 => omite o campo (modelos que
        // não suportam thinkingConfig, como gemini-2.0-flash).
        $thinkingBudget = (int) ($this->config['thinking_budget'] ?? 0);
        if ($thinkingBudget >= 0) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => $thinkingBudget];
        }

        // postJson() cuida de timeout, retry transitório e erro amigável.
        $response = $this->postJson(
            $url,
            [
                'x-goog-api-key' => $apiKey,
                'content-type'   => 'application/json',
            ],
            [
                // Prompt de sistema fica num campo dedicado nesta API.
                'system_instruction' => [
                    'parts' => [['text' => $this->prompts->systemPrompt()]],
                ],
                'contents' => [
                    [
                        'role'  => 'user',
                        'parts' => [['text' => $userPrompt]],
                    ],
                ],
                'generationConfig' => $generationConfig,
            ],
        );

        // candidates[0].content.parts[].text — concatena os blocos de texto.
        $text = '';
        foreach ((array) $response->json('candidates.0.content.parts', []) as $part) {
            $text .= (string) ($part['text'] ?? '');
        }

        return $text;
    }
}
