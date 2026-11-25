<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Create / update a barangay. Only the Super Admin may submit it. */
class BarangayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => Str::upper(trim((string) $this->input('code')))]);
    }

    public function rules(): array
    {
        $id = $this->route('barangay')?->id;

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('barangays', 'name')
                    ->where(fn ($q) => $q
                        ->where('municipality', $this->input('municipality'))
                        ->where('province', $this->input('province')))
                    ->ignore($id),
            ],
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('barangays', 'code')->ignore($id)],
            'municipality' => ['required', 'string', 'max:150'],
            'province' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'That barangay already exists in this municipality and province.',
            'code.unique' => 'That barangay code is already in use.',
            'contact_number.regex' => 'Please enter a valid contact number.',
        ];
    }
}
