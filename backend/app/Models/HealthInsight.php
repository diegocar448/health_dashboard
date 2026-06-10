<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Interpretação de uma leitura, produzida pela IA.
 *
 * @property int         $id
 * @property int         $health_reading_id
 * @property string      $summary
 * @property int|null    $wellness_score
 * @property array       $recommendations  Lista de {title, description, category}
 * @property string      $provider
 * @property string      $model
 */
class HealthInsight extends Model
{
    /** @use HasFactory<\Database\Factories\HealthInsightFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'health_reading_id',
        'summary',
        'wellness_score',
        'recommendations',
        'provider',
        'model',
    ];

    /**
     * "recommendations" é persistido como JSON e exposto como array PHP.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recommendations' => 'array',
            'wellness_score'  => 'integer',
        ];
    }

    /**
     * Leitura à qual esta interpretação pertence.
     *
     * @return BelongsTo<HealthReading, $this>
     */
    public function reading(): BelongsTo
    {
        return $this->belongsTo(HealthReading::class, 'health_reading_id');
    }
}
