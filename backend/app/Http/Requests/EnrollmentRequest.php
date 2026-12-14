<?php

namespace App\Http\Requests;

use App\Models\Teacher;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnrollmentRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'student_id' => 'required|integer|exists:students,id',
            'instrument_id' => [
                'required',
                'integer',
                'exists:instruments,id',
                // One active enrollment per student and instrument; ended ones are history
                Rule::when($this->boolean('attivo', true), [
                    Rule::unique('enrollments')
                        ->where('student_id', $this->input('student_id'))
                        ->where('attivo', true)
                        ->ignore($this->route('enrollment')),
                ]),
            ],
            'teacher_id' => [
                'required',
                'integer',
                'exists:teachers,id',
                function (string $attribute, mixed $value, Closure $fail) {
                    $teaches = Teacher::whereKey($value)
                        ->whereRelation('instruments', 'instruments.id', $this->input('instrument_id'))
                        ->exists();
                    if (! $teaches) {
                        $fail('L\'insegnante non insegna questo strumento.');
                    }
                },
            ],
            'data_inizio' => 'required|date_format:Y-m-d',
            'attivo' => 'boolean',
            'note' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'instrument_id.unique' => 'L\'allievo ha già un\'iscrizione attiva per questo strumento.',
        ];
    }
}
