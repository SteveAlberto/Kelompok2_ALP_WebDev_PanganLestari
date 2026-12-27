<?php

namespace App\Http\Requests\Auth;

use App\Services\StoreService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'phone' => ['sometimes', 'required', 'string', 'min:9', 'max:20'],
            'district' => ['nullable', 'string', Rule::in(StoreService::MAKASSAR_DISTRICTS)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ];
    }
}
