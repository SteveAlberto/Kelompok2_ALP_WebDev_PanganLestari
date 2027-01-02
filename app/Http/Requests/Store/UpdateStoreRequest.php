<?php

namespace App\Http\Requests\Store;

use App\Services\StoreService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('district')) && trim($this->input('district')) !== '') {
            $matched = app(StoreService::class)->matchDistrict($this->input('district'));
            if ($matched !== null) {
                $this->merge(['district' => $matched]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'store_name' => ['sometimes', 'required', 'string', 'max:120'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'district' => ['sometimes', 'required', 'string', Rule::in(StoreService::MAKASSAR_DISTRICTS)],
            'pickup_hours' => [
                'sometimes',
                'required',
                'string',
                'max:60',
                StoreService::pickupHoursRule(),
            ],
            'maps_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
