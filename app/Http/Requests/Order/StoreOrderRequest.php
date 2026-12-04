<?php

namespace App\Http\Requests\Order;

use App\Http\Services\OrderService;
use App\Models\OrderItem;
use App\Models\Scheme;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(OrderService $orders): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);
        $scheme = $this->route('scheme');
        abort_unless($scheme instanceof Scheme, 404);
        $orders->authorizeScheme($user, $scheme);

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.OrderService::MAX_QUANTITY],
            'quote' => ['required', 'string', 'size:64'],
            'items' => ['required', 'array', 'list', 'max:'.OrderService::MAX_QUANTITY],
            'items.*' => ['required', 'array:'.implode(',', array_keys(OrderItem::MEASUREMENT_FIELDS))],
        ];

        foreach (OrderItem::MEASUREMENT_FIELDS as $key => $field) {
            $rules["items.*.{$key}"] = [
                $field['required'] ? 'required' : 'nullable',
                'integer',
                "between:{$field['min']},{$field['max']}",
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.required' => 'Укажите мерки для каждого экземпляра.',
            'items.*.height_cm.required' => 'Укажите рост.',
            'items.*.*.integer' => 'Введите целое число.',
            'items.*.*.between' => 'Введите значение от :min до :max.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['quantity' => 'количество экзоскелетов', 'quote' => 'данные заказа'];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['quantity', 'items'])) {
                    return;
                }

                if (count($this->input('items')) !== $this->integer('quantity')) {
                    $validator->errors()->add('items', 'Число наборов мерок должно совпадать с количеством экзоскелетов.');
                }
            },
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('orders.create', $this->route('scheme'));
    }
}
