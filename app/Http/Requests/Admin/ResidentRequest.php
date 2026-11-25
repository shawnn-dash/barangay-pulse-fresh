<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Create / update a resident record. Only a Barangay Admin may submit it. */
class ResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $id = $this->route('resident'); // null when creating

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'purok' => ['nullable', 'string', 'max:50'],
            'birthdate' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            // Only these two types can ever be set here: never admin / super_admin.
            'role' => ['required', Rule::in(User::RESIDENT_ROLES)],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email address already exists.',
            'phone.regex' => 'Please enter a valid mobile number.',
            'role.in' => 'Choose either Resident or Youth / SK Member.',
            'birthdate.before' => 'Birth date must be in the past.',
        ];
    }
}
