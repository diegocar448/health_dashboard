<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Autenticação por token (Sanctum).
 *
 * Emite tokens Bearer pessoais. O escopo de acesso de todo o resto da API
 * deriva do usuário autenticado por estes tokens (OWASP A01/A07).
 */
final class AuthController extends Controller
{
    /**
     * Cadastra um usuário e já devolve um token de acesso.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return $this->respondWithToken($user, 'Conta criada com sucesso.', 201);
    }

    /**
     * Autentica por e-mail/senha e devolve um token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        // Verificação em tempo constante via Hash::check, com mensagem genérica
        // (não revela se o e-mail existe — evita enumeração de usuários).
        if ($user === null || !Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciais inválidas.'],
            ]);
        }

        return $this->respondWithToken($user, 'Login realizado com sucesso.');
    }

    /**
     * Revoga o token atual (logout).
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var \Laravel\Sanctum\PersonalAccessToken $token */
        $token = $request->user()->currentAccessToken();
        $token->delete();

        return response()->json(['message' => 'Logout realizado.']);
    }

    /**
     * Retorna o usuário autenticado.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->only(['id', 'name', 'email']),
        ]);
    }

    /**
     * Emite um novo token e monta a resposta padrão de autenticação.
     */
    private function respondWithToken(User $user, string $message, int $status = 200): JsonResponse
    {
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'message' => $message,
            'data'    => [
                'user'  => $user->only(['id', 'name', 'email']),
                'token' => $token,
            ],
        ], $status);
    }
}
