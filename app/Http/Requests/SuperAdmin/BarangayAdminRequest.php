<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\Barangay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Create / update a Barangay Admin. Only the Super Admin may submit it. */
class BarangayAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $admin = $this->route('admin'); // null when creating
        $creating = $admin === null;
        $currentBarangayId = $admin?->barangay_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin?->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            // Must be an ACTIVE barangay (an edit may keep the admin's current one even if it
            // was later deactivated). The OR is wrapped in its own group on purpose.
            'barangay_id' => [
                'required', 'integer',
                Rule::exists('barangays', 'id')->where(fn ($q) => $q->where(function ($g) use ($currentBarangayId) {
                    $g->where('status', Barangay::STATUS_ACTIVE);
                    if ($currentBarangayId) {
                        $g->orWhere('id', $currentBarangayId);
                    }
                })),
            ],
            'password' => [
                $creating ? 'required' : 'nullable',
                'confirmed',
                Password::min(12)->letters()->numbers(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'barangay_id.required' => 'Please assign the administrator to a barangay.',
            'barangay_id.exists' => 'The selected barangay is not available.',
            'phone.regex' => 'Please enter a valid mobile number.',
        ];
    }
}
