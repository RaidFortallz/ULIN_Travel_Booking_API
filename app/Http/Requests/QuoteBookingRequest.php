<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuoteBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $max = (int) config('booking.max_participants');

        return [
            'destination' => ['required', 'string', 'max:160'],
            'visit_date' => ['required', 'date_format:Y-m-d'],
            'tickets' => ['required', 'array'],
            'tickets.adult' => ['nullable', 'integer', 'min:0', "max:{$max}"],
            'tickets.child' => ['nullable', 'integer', 'min:0', "max:{$max}"],
            'addons' => ['nullable', 'array', 'max:10'],
            'addons.*' => ['integer', 'distinct'],
        ];
    }
}