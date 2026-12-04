<?php

namespace App\Http\Requests\Auth;

use App\Composables\PasswordValidation;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use PasswordValidation;
    
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'email'],
            'password' => $this->getPasswordReceiveValidation(),
            'remember' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Укажите почту.',
            'login.email' => 'Укажите почту.',
            'password.required' => 'Укажите пароль.',
            'password.string' => 'Пароль введён не в формате пароля.',
            'password.regex' => 'Недопустимые символы для пароля. Допустимые: латиница, цифры, спецсимволы.',
        ];
    }
}
