<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validação do cadastro de usuário.
 *
 * A política de senha forte (Password::defaults) reforça a proteção de
 * credenciais (OWASP A07 — Identification & Authentication Failures).
 */
final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            // Mínimo de 8 caracteres + confirmação ("password_confirmation").
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'              => 'O campo nome é obrigatório.',
            'name.string'                => 'O campo nome deve ser um texto.',
            'name.max'                   => 'O campo nome não pode ter mais de 255 caracteres.',
            'email.required'             => 'O campo e-mail é obrigatório.',
            'email.email'                => 'O campo e-mail deve ser um endereço de e-mail válido.',
            'email.max'                  => 'O campo e-mail não pode ter mais de 255 caracteres.',
            'email.unique'               => 'Este e-mail já está registrado.',
            'password.required'          => 'O campo senha é obrigatório.',
            'password.confirmed'         => 'As senhas não coincidem.',
            'password.min'               => 'A senha deve ter no mínimo 8 caracteres.',
        ];
    }
}
