<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'category_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'unit' => ['sometimes', 'required', Rule::in(['250 gr', '500 gr', '1 kg'])],
            'condition_note' => ['sometimes', 'required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'original_price' => ['sometimes', 'required', 'integer', 'min:500', 'max:10000000'],
            'discount_price' => ['sometimes', 'required', 'integer', 'min:100', 'max:10000000'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0', 'max:999'],
            'expected_stock' => ['required_with:stock', 'integer', 'min:0'],
            'pickup_start' => ['sometimes', 'required', 'date_format:H:i'],
            'pickup_deadline' => ['sometimes', 'required', 'date_format:H:i'],
            'status' => ['sometimes', 'required', Rule::in(['available', 'sold_out', 'expired'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photo_2' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo_2' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama bahan',
            'category_ids' => 'Kategori bahan',
            'category_ids.*' => 'Kategori bahan',
        ];
    }
}
