<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TeacherRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:255',
            'cognome' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'attivo' => 'boolean',
            'note' => 'nullable|string',
            // Omitted: the instruments stay as they are
            'instrument_ids' => 'sometimes|array',
            'instrument_ids.*' => 'integer|distinct|exists:instruments,id',
        ];
    }
}
