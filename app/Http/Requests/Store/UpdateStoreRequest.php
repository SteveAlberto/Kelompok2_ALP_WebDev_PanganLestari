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
                'regex:/^(?:[\pL\s,]+)?\d{2}[:.]\d{2}\s*[-–]\s*\d{2}[:.]\d{2}(?:\s*WITA)?$/u',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (preg_match('/(\d{2})[:.](\d{2})\s*[-–]\s*(\d{2})[:.](\d{2})/', (string) $value, $m)) {
                        $startMin = ((int) $m[1]) * 60 + ((int) $m[2]);
                        $endMin = ((int) $m[3]) * 60 + ((int) $m[4]);
                        if ((int) $m[1] > 23 || (int) $m[2] > 59 || (int) $m[3] > 23 || (int) $m[4] > 59 || $endMin <= $startMin) {
                            $fail('Jam operasional harus memuat rentang waktu yang valid (mis. 08:00-19:00 WITA) dengan jam tutup lebih akhir.');
                        }
                    }
                },
            ],
            'maps_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
