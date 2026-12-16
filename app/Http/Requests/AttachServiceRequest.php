<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachServiceRequest extends FormRequest
{
    public function rules(): array
    {
        return ['type' => ['required', Rule::enum(ServiceType::class)]];
    }
}
