<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Isolamento de teste: NUNCA chamamos a IA real (sem rede, determinístico).
        // Forçamos o provedor mock aqui porque o ambiente do processo do container
        // (env_file do Docker) injeta LLM_PROVIDER=gemini e vence o <env> do
        // phpunit.xml. Como o binding lê config('llm.provider') na resolução
        // (lazy), sobrescrever a config no setUp garante o mock em todo teste.
        config([
            'llm.provider' => 'mock',
            'llm.anthropic.api_key' => null,
            'llm.gemini.api_key' => null,
        ]);
    }
}
