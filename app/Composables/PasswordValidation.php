<?php

namespace App\Composables;

trait PasswordValidation
{
    private string $regex = 'regex:/^[0-9a-zA-Z%:\.,\(\)\[\]\{\};\*\!\/<>\_\-\–@#\$\?\&\^\\\"\'\~]+$/';

    /**
     * сразу идет поиск "password_confirmation", из-за правила "confirmed"
     */
    protected function getPasswordCreateValidation(bool $required = true)
    {
        return array_merge($required ? ['required'] : [], ['string', 'confirmed', 'min:8', 'max:255', $this->regex]);
    }

    protected function getPasswordReceiveValidation(bool $required = true)
    {
        return array_merge($required ? ['required'] : [], ['string', $this->regex]);
    }
}
