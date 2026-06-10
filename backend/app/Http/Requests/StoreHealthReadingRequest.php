<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação da entrada de uma nova leitura de biomarcadores.
 *
 * A validação é a primeira barreira de segurança (OWASP A03 — Injection /
 * dados malformados): nenhum valor chega ao Service ou ao banco sem passar por
 * aqui. As faixas (min/max) também evitam dados absurdos que poluiriam a IA.
 */
final class StoreHealthReadingRequest extends FormRequest
{
    /**
     * A autorização de acesso é feita pelo middleware auth:sanctum na rota;
     * aqui liberamos a passagem para a etapa de validação.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // Horas de sono: numérico, faixa fisiologicamente plausível.
            'sleep_hours'   => ['required', 'numeric', 'min:0', 'max:24'],

            // Glicose em mg/dL: inteiro dentro de faixa clínica ampla.
            'glucose_mg_dl' => ['required', 'integer', 'min:20', 'max:600'],

            // HRV em ms: inteiro positivo dentro de faixa plausível.
            'hrv_ms'        => ['required', 'integer', 'min:1', 'max:300'],

            // Data da medição: opcional; nunca no futuro.
            'recorded_at'   => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * Mensagens amigáveis em pt-BR para o app mobile exibir ao usuário.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sleep_hours.required'   => 'As horas de sono são obrigatórias.',
            'sleep_hours.numeric'    => 'Horas de sono deve ser um número.',
            'sleep_hours.min'        => 'Horas de sono devem estar entre 0 e 24.',
            'sleep_hours.max'        => 'Horas de sono devem estar entre 0 e 24.',

            'glucose_mg_dl.required' => 'Glicose é obrigatória.',
            'glucose_mg_dl.integer'  => 'Glicose deve ser um número inteiro.',
            'glucose_mg_dl.min'      => 'Glicose deve estar entre 20 e 600 mg/dL.',
            'glucose_mg_dl.max'      => 'Glicose deve estar entre 20 e 600 mg/dL.',

            'hrv_ms.required'        => 'HRV é obrigatório.',
            'hrv_ms.integer'         => 'HRV deve ser um número inteiro.',
            'hrv_ms.min'             => 'HRV deve estar entre 1 e 300 ms.',
            'hrv_ms.max'             => 'HRV deve estar entre 1 e 300 ms.',

            'recorded_at.date'       => 'Data da medição inválida.',
            'recorded_at.before_or_equal' => 'Data da medição não pode ser no futuro.',
        ];
    }
}
