<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'unit' => ['required', Rule::in(['250 gr', '500 gr', '1 kg'])],
            'condition_note' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'original_price' => ['required', 'integer', 'min:500', 'max:10000000'],
            'discount_price' => ['required', 'integer', 'min:100', 'max:10000000', 'lt:original_price'],
            'stock' => ['required', 'integer', 'min:0', 'max:999'],
            'pickup_start' => ['required', 'date_format:H:i'],
            'pickup_deadline' => ['required', 'date_format:H:i', 'after:pickup_start'],
            'status' => ['nullable', Rule::in(['available', 'sold_out'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'photo_2' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
