<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and update share the rules, except the password: required for a new
 * user, optional when editing (left empty it stays as it is). Whoever edits
 * their own account has two more rules: the role is locked, and changing the
 * email or the password needs the current password.
 * Authorization lives in UserPolicy.
 */
class UserRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users')->ignore($this->route('user')),
            ],
            'role' => [
                'required',
                Rule::enum(Role::class),
                // An admin who demoted themselves could not undo it, and anyone
                // could promote themselves
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->editsSelf() && $value !== $this->user()->role->value) {
                        $fail('Non puoi cambiare il tuo ruolo.');
                    }
                },
            ],
            'password' => [
                $this->isMethod('POST') ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            // The teacher record of an insegnante account, one account per record
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::prohibitedIf($this->input('role') !== Role::Insegnante->value),
                'exists:teachers,id',
                Rule::unique('users')->ignore($this->route('user')),
            ],
        ];

        if ($this->editsSelf()) {
            // The email is the login and the password the key: a stolen session
            // must not be able to lock the owner out. Setting someone else's
            // password (an admin) needs no proof.
            // nullable: the form always sends the field, empty when not needed
            $rules['current_password'] = ['nullable', Rule::requiredIf($this->changesLogin()), 'current_password'];
            $rules['password'][] = 'different:current_password';
        }

        return $rules;
    }

    /**
     * An empty password on update means "keep the current one", not "set it to
     * null"; the current password is only proof, never saved.
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        if ($key === null) {
            unset($data['current_password']);

            if (empty($data['password'])) {
                unset($data['password']);
            }

            // The link decides which students a teacher sees: nobody moves
            // or drops their own, whatever they send
            if ($this->editsSelf()) {
                unset($data['teacher_id']);
            }
        }

        return $data;
    }

    public function attributes(): array
    {
        return ['teacher_id' => 'scheda insegnante'];
    }

    public function messages(): array
    {
        return [
            'teacher_id.prohibited' => 'Solo un account insegnante ha una scheda insegnante.',
            'teacher_id.unique' => 'Questa scheda insegnante è già collegata a un altro account.',
        ];
    }

    /** The route has no {user} on create: nobody is editing themselves there */
    private function editsSelf(): bool
    {
        return (string) $this->user()->getKey() === (string) $this->route('user');
    }

    private function changesLogin(): bool
    {
        return $this->input('email') !== $this->user()->email || $this->filled('password');
    }
}
