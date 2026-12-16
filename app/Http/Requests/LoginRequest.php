<?php

namespace App\Http\Requests;

use App\Support\Display;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public const ERROR = 'Неверный логин или пароль';

    public function rules(): array
    {
        return ['login' => ['required', 'string', 'max:254'], 'password' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['login.*' => self::ERROR, 'password.*' => self::ERROR];
    }

    public function identity(): array
    {
        $login = mb_strtolower(trim($this->validated('login')));
        $phone = Display::normalizePhone($login);

        return $phone ? ['phone', $phone] : ['email', $login];
    }
}
