<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'referente_nome' => 'nullable|string|max:255',
            'referente_cognome' => 'nullable|string|max:255',
            'referente_relazione' => 'nullable|string|max:50',
            // Whoever is to be contacted needs a way to be reached
            'referente_telefono' => [
                'nullable',
                'string',
                'max:20',
                Rule::when($this->boolean('contatto_referente'), 'required_without:referente_email'),
            ],
            'referente_email' => 'nullable|email|max:255',
            'contatto_referente' => 'boolean',
            'attivo' => 'boolean',
            'note' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'referente_telefono.required_without' => 'Per contattare il referente serve il suo telefono o la sua email.',
        ];
    }
}
