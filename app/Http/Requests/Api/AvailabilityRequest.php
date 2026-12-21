<?php

namespace App\Http\Requests\Api;

use App\Models\RestaurantSetting;
use Illuminate\Foundation\Http\FormRequest;

class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        /** @var RestaurantSetting $setting */
        $setting = $this->route('slug');
        $today = now($setting->timezone)->startOfDay();

        return [
            'date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today->addDays($setting->booking_window_days)->toDateString(),
            ],
            'party_size' => ['required', 'integer', 'between:1,12'],
        ];
    }
}
