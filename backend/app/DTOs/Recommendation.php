<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Uma recomendação de hábito diário gerada pela IA.
 *
 * Estrutura fixa (title/description/category) que o app mobile consome
 * diretamente para renderizar a lista de recomendações do dashboard.
 */
final readonly class Recommendation
{
    public function __construct(
        public string $title,
        public string $description,
        /** Categoria livre: sleep | nutrition | activity | stress | general */
        public string $category = 'general',
    ) {
    }

    /**
     * Constrói a partir de um item retornado pela IA, com tolerância a campos
     * ausentes (a IA pode, ocasionalmente, omitir a categoria).
     *
     * @param array<string, mixed> $item
     */
    public static function fromArray(array $item): self
    {
        return new self(
            title: (string) ($item['title'] ?? 'Recomendação'),
            description: (string) ($item['description'] ?? ''),
            category: (string) ($item['category'] ?? 'general'),
        );
    }

    /** @return array{title: string, description: string, category: string} */
    public function toArray(): array
    {
        return [
            'title'       => $this->title,
            'description' => $this->description,
            'category'    => $this->category,
        ];
    }
}
