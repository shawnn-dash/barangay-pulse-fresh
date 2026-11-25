<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Editing your OWN profile. Only name/email/phone (+ address, purok, birthdate for residents)
 * are accepted; role, barangay and status can never be changed here.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $user = $this->user();
        $resident = $user->isResidentArea();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [$resident ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
        ];

        if ($resident) {
            $rules['address'] = ['nullable', 'string', 'max:255'];
            $rules['purok'] = ['nullable', 'string', 'max:50'];
            $rules['birthdate'] = ['nullable', 'date', 'before:today', 'after:1900-01-01'];
        }

        // Changing the login email needs the current password.
        if ($this->input('email') !== $user->email) {
            $rules['email_password'] = ['required', 'current_password'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email address already exists.',
            'phone.regex' => 'Please enter a valid mobile number.',
            'email_password.required' => 'Enter your current password to change your email address.',
            'email_password.current_password' => 'That password is not correct.',
            'birthdate.before' => 'Birth date must be in the past.',
        ];
    }
}
