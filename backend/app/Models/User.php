<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuário da aplicação.
 *
 * Usa Sanctum (HasApiTokens) para autenticação por token Bearer na API.
 * Cada usuário é dono das suas leituras de saúde — esse vínculo é o que
 * garante o isolamento de dados entre contas (OWASP A01 — Broken Access
 * Control): nenhum endpoint expõe leituras de outro usuário.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Casts de atributos. "hashed" garante que a senha seja sempre
     * armazenada com hash bcrypt, nunca em texto puro (OWASP A02).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Leituras de biomarcadores pertencentes a este usuário.
     *
     * @return HasMany<HealthReading, $this>
     */
    public function healthReadings(): HasMany
    {
        return $this->hasMany(HealthReading::class);
    }
}
