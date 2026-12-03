<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingRequestStoreRequest extends FormRequest
{
    public const DURATIONS = [
        '6 Months',
        '11 Months',
        '12 Months (1 Year)',
        '24 Months (2 Years)',
        '36 Months (3 Years)',
    ];

    public function authorize(): bool
    {
        return $this->user()?->isCustomer() ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
            'move_in_date' => ['required', 'date', 'after_or_equal:today'],
            'rental_duration' => ['required', Rule::in(self::DURATIONS)],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Please enter a valid 10-digit mobile number.',
            'move_in_date.after_or_equal' => 'Please choose today or a future move-in date.',
        ];
    }
}
