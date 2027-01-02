<?php

namespace App\Http\Requests\Auth;

use App\Services\StoreService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:9', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in(['buyer', 'seller'])],
            'district' => [
                'nullable',
                'required_if:role,seller',
                'string',
                Rule::in(StoreService::MAKASSAR_DISTRICTS),
            ],
            'store_name' => ['nullable', 'required_if:role,seller', 'string', 'max:120'],
            'address' => ['nullable', 'required_if:role,seller', 'string', 'max:255'],
            'pickup_hours' => ['nullable', 'string', 'max:60', StoreService::pickupHoursRule()],
            'maps_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
