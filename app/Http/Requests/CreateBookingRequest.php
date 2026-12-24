<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s\-()]/', '', (string) $this->input('contact_phone', ''));

        $this->merge([
            'contact_phone' => $phone,
            'idempotency_key' => $this->header('Idempotency-Key'),
        ]);
    }

    public function rules(): array
    {
        $max = (int) config('booking.max_participants');

        return [
            'idempotency_key' => ['required', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'destination' => ['required', 'string', 'max:160'],
            'visit_date' => ['required', 'date_format:Y-m-d'],
            'tickets' => ['required', 'array'],
            'tickets.adult' => ['nullable', 'integer', 'min:0', "max:{$max}"],
            'tickets.child' => ['nullable', 'integer', 'min:0', "max:{$max}"],
            'addons' => ['nullable', 'array', 'max:10'],
            'addons.*' => ['integer', 'distinct'],
            'contact_name' => ['required', 'string', 'min:2', 'max:100'],
            'contact_email' => ['required', 'email', 'max:190'],
            'contact_phone' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'travelers' => ['nullable', 'array', 'max:9'],
            'travelers.*.full_name' => ['required', 'string', 'min:2', 'max:100'],
            'travelers.*.type' => ['required', 'in:adult,child'],
        ];
    }

    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'The Idempotency-Key header is required.',
            'contact_phone.regex' => 'Enter a valid phone number (8 to 15 digits).',
        ];
    }
}