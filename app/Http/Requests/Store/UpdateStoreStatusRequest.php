<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_open') && ! is_bool($this->input('is_open'))) {
            $parsed = filter_var($this->input('is_open'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) {
                $this->merge(['is_open' => $parsed]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'is_open' => ['required', 'boolean'],
        ];
    }
}
