<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and update share the rules, except the password: required for a new
 * user, optional when editing (left empty it stays as it is).
 * Authorization lives in UserPolicy.
 */
class UserRequest extends FormRequest
{
    public function rules(): array
    {
        return [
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
                // An admin who demoted themselves could not undo it. The route
                // has no {user} on create, so nobody is editing themselves there.
                function (string $attribute, mixed $value, Closure $fail) {
                    $editsSelf = (string) $this->user()->getKey() === (string) $this->route('user');

                    if ($editsSelf && $value !== $this->user()->role->value) {
                        $fail('Non puoi cambiare il tuo ruolo.');
                    }
                },
            ],
            'password' => [
                $this->isMethod('POST') ? 'required' : 'nullable',
                'string',
                'min:8',
            ],
        ];
    }

    /** An empty password on update means "keep the current one", not "set it to null" */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);

        if ($key === null && empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
