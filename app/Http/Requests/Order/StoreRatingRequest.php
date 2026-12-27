<?php

namespace App\Http\Requests\Order;

use App\Services\StoreReviewService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', Rule::in(StoreReviewService::ALLOWED_TAGS)],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }
}
