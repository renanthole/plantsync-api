<?php

namespace App\Http\Requests\ShiftTransfers;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftTransferRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shift_id'           => ['required', 'uuid', 'exists:shift_assignments,id'],
            // Destino é um colega da equipe OU, na opção "Outros", um
            // profissional externo identificado apenas pelo nome.
            'to_collaborator_id'         => ['nullable', 'required_without:external_professional_name', 'prohibits:external_professional_name', 'uuid', 'exists:users,id'],
            'external_professional_name' => ['nullable', 'required_without:to_collaborator_id', 'string', 'min:3', 'max:150'],
            // Trecho do plantão a transferir; sem horários, vale o plantão inteiro.
            'start_time'                 => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time'                   => ['nullable', 'required_with:start_time', 'date_format:H:i'],
            'reason'                     => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_collaborator_id.required_without'         => 'Selecione um colega ou informe o profissional externo.',
            'external_professional_name.required_without' => 'Selecione um colega ou informe o profissional externo.',
            'to_collaborator_id.prohibits'                => 'Informe apenas um destino: colega ou profissional externo.',
            'external_professional_name.min'              => 'Informe o nome completo do profissional externo.',
        ];
    }
}
