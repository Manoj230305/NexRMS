<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $tenant = $this->route('tenant');
        $isVacated = $tenant && $tenant->status === 'Vacated';

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'address' => ['required', 'string', 'min:6', 'max:500'],
            'property_id' => [$isVacated ? 'nullable' : 'required', 'integer', 'exists:properties,id'],
            'booking_request_id' => ['nullable', 'integer', 'exists:booking_requests,id'],
            'monthly_rent' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'security_deposit' => ['required', 'numeric', 'min:0', 'max:50000000'],
            'start_date' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
        ];
    }
}
