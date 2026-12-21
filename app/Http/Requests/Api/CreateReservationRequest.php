<?php

namespace App\Http\Requests\Api;

use App\Enums\SeatingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'party_size' => ['required', 'integer', 'between:1,12'],
            'guest_name' => ['required', 'string', 'max:100'],
            'guest_phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 -]{6,18}[0-9]$/'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'accepted_seating_types' => ['sometimes', 'array', 'min:1', 'max:3'],
            'accepted_seating_types.*' => ['distinct', Rule::enum(SeatingType::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
