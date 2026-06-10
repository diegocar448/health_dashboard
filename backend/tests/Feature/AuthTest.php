<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Testa o fluxo de autenticação por token (Sanctum) e a proteção de rotas.
 */
final class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_pode_se_registrar_e_recebe_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'password' => 'senha-super-segura',
            'password_confirmation' => 'senha-super-segura',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email'], 'token']]);

        $this->assertDatabaseHas('users', ['email' => 'maria@example.com']);
    }

    public function test_login_com_credenciais_validas_devolve_token(): void
    {
        User::factory()->create([
            'email' => 'joao@example.com',
            'password' => Hash::make('segredo123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'joao@example.com',
            'password' => 'segredo123',
        ])->assertOk()->assertJsonPath('data.user.email', 'joao@example.com');
    }

    public function test_login_com_senha_errada_falha_com_mensagem_generica(): void
    {
        User::factory()->create([
            'email' => 'joao@example.com',
            'password' => Hash::make('segredo123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'joao@example.com',
            'password' => 'errada',
        ])->assertStatus(422)->assertJsonValidationErrorFor('email');
    }

    public function test_rota_protegida_exige_autenticacao(): void
    {
        // Sem token → 401 Unauthorized.
        $this->getJson('/api/readings')->assertUnauthorized();
    }
}
