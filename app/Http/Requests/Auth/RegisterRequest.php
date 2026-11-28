<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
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
            'surname' => ['required', 'string', 'max:255', 'regex:/^[а-яА-Я]*$/u'],
            'name' => ['required', 'string', 'max:255', 'regex:/^[а-яА-Я]*$/u'],
            'patronymic' => ['nullable', 'string', 'max:255', 'regex:/^[а-яА-Я]*$/u'],
            'phone' => ['required', 'string', 'digits:11', 'unique:users,phone'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', 'min:8', User::PASSWORD_REGEX_VALIDATION],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $requiredPrefix = 'Укажите ';

        return [
            'surname.regex' => "Неправильный формат фамилии.",
            'name.regex' => "Неправильный формат имени.",
            'patronymic.regex' => "Неправильный формат отчества.",
            'phone.required' => $requiredPrefix.'телефон.',
            'email.required' => $requiredPrefix.'почту.',
            'name.required' => $requiredPrefix.'имя.',
            'surname.required' => $requiredPrefix.'фамилию.',
            'phone.digits' => 'Телефон должен состоять из 11 цифр, например 79001234567.',
            'phone.unique' => 'Телефон занят.',
            'email.unique' => 'Пользователь с таким email уже зарегистрирован.',
            'password.confirmed' => 'Пароли не совпадают.',
            'password.min' => 'Пароль должен содержать минимум 8 символов.',
            'password.regex' => 'Недопустимые символы для пароля. Допустимые: латиница, цифры, спецсимволы.',
            'password.string' => 'Пароль прислан не в формате строки.',
        ];
    }
}
