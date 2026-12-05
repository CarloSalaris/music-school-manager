<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create and update share the rules: the form always sends the whole record.
 * No authorize(): authorization will live in policies, not in each request.
 */
class StudentRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:255',
            'cognome' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'data_nascita' => 'nullable|date_format:Y-m-d',
            'codice_fiscale' => 'nullable|string|max:16',
            'indirizzo' => 'nullable|string|max:255',
            'citta' => 'nullable|string|max:255',
            'cap' => 'nullable|string|max:10',
            'genitore_nome' => 'nullable|string|max:255',
            'genitore_cognome' => 'nullable|string|max:255',
            'genitore_telefono' => 'nullable|string|max:20',
            'genitore_email' => 'nullable|email|max:255',
            'attivo' => 'boolean',
            'note' => 'nullable|string',
        ];
    }
}
