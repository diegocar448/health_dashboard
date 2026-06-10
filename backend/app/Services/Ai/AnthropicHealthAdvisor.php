<?php

declare(strict_types=1);

namespace App\Services\Ai;

use RuntimeException;

/**
 * Conselheiro de saúde apoiado pela API da Anthropic (Claude).
 *
 * Integração via API REST oficial (POST /v1/messages). Optamos por HTTP direto
 * (em vez do SDK) para deixar o contrato explícito e didático e por o contrato
 * REST (anthropic-version) ser estável. A chamada fica atrás da interface
 * AiHealthAdvisor, então o resto da aplicação não conhece este detalhe.
 *
 * Toda a montagem de DTOs e o parsing de JSON vivem em
 * {@see AbstractJsonHealthAdvisor}; aqui só mora o transporte HTTP específico
 * da Anthropic.
 */
final class AnthropicHealthAdvisor extends AbstractJsonHealthAdvisor
{
    protected function providerName(): string
    {
        return 'anthropic';
    }

    /**
     * Executa uma chamada à Messages API e devolve o texto do primeiro bloco.
     */
    protected function requestCompletion(string $userPrompt): string
    {
        $apiKey = $this->config['api_key'] ?? null;
        if (empty($apiKey)) {
            // Sem chave não há como chamar a API — falha explícita (sem mock).
            throw new RuntimeException('ANTHROPIC_API_KEY ausente.');
        }

        // postJson() cuida de timeout, retry transitório e erro amigável.
        $response = $this->postJson(
            $this->config['base_url'] . '/v1/messages',
            // Headers obrigatórios da API da Anthropic.
            [
                'x-api-key'         => $apiKey,
                'anthropic-version' => $this->config['version'],
                'content-type'      => 'application/json',
            ],
            [
                'model'      => $this->config['model'],
                'max_tokens' => $this->config['max_tokens'],
                'system'     => $this->prompts->systemPrompt(),
                'messages'   => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ],
        );

        // A resposta traz content[] com blocos; pegamos o primeiro bloco de texto.
        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? null) === 'text') {
                return (string) ($block['text'] ?? '');
            }
        }

        return '';
    }
}
