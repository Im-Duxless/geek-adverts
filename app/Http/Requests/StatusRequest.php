<?php

namespace App\Http\Requests;

use App\Enums\AdvertStatus;
use App\Models\DeclineReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'expected_status' => ['required', Rule::enum(AdvertStatus::class)],
            'status' => ['required', Rule::enum(AdvertStatus::class)],
            'decline_reason_id' => [
                Rule::excludeIf($this->input('status') !== AdvertStatus::Declined->value),
                'required', 'integer', 'exists:decline_reasons,id',
            ],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || $this->input('status') !== AdvertStatus::Declined->value) {
                return;
            }
            if (DeclineReason::find($this->integer('decline_reason_id'))?->requires_comment && ! $this->filled('comment')) {
                $validator->errors()->add('comment', 'Для причины «Другое» укажите комментарий.');
            }
        }];
    }
}
