<?php

namespace App\Http\Requests;

use App\Enums\AdvertStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvertFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'array', 'max:3'],
            'status.*' => [Rule::enum(AdvertStatus::class)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'price_from' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'price_to' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'active' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', Rule::in(['created_at', 'price', 'views'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('adverts.index');
    }
}
