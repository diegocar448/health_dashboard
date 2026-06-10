<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Leitura de biomarcadores: um snapshot de saúde informado pelo usuário.
 *
 * Responsabilidade única (SRP): representar o registro persistido e suas
 * relações. Nenhuma regra de negócio aqui — orquestração fica nos Services.
 *
 * @property int    $id
 * @property int    $user_id
 * @property float  $sleep_hours
 * @property int    $glucose_mg_dl
 * @property int    $hrv_ms
 * @property \Illuminate\Support\Carbon $recorded_at
 */
class HealthReading extends Model
{
    /** @use HasFactory<\Database\Factories\HealthReadingFactory> */
    use HasFactory;

    /**
     * Atributos preenchíveis em massa. A whitelist explícita protege contra
     * mass assignment (OWASP A08): só estes campos podem vir do cliente.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'sleep_hours',
        'glucose_mg_dl',
        'hrv_ms',
        'recorded_at',
    ];

    /**
     * Conversões de tipo: garantem que a aplicação sempre receba os valores
     * com o tipo correto (float/int/Carbon), independentemente do driver de BD.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sleep_hours'   => 'float',
            'glucose_mg_dl' => 'integer',
            'hrv_ms'        => 'integer',
            'recorded_at'   => 'datetime',
        ];
    }

    /**
     * Usuário dono desta leitura.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Interpretação gerada pela IA para esta leitura (relação 1:1).
     *
     * @return HasOne<HealthInsight, $this>
     */
    public function insight(): HasOne
    {
        return $this->hasOne(HealthInsight::class);
    }
}
