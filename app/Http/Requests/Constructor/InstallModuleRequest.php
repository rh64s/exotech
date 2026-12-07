<?php

namespace App\Http\Requests\Constructor;

use App\Http\Requests\Catalog\CatalogShowRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InstallModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update-scheme', $this->route('scheme'));
    }

    public function rules(): array
    {
        return [
            'module_id' => ['required', 'integer', Rule::exists('modules', 'id')],
            'frame_slot_id' => ['required', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'types' => ['sometimes', 'array', 'max:50'],
            'types.*' => ['integer', 'exists:module_types,id'],
            'characteristic_values' => ['sometimes', 'array', 'list', 'max:50'],
            'characteristic_values.*' => ['required', 'integer', 'min:1', 'distinct'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', ...($this->filled('min_price') ? ['gte:min_price'] : [])],
            'sort' => ['nullable', 'in:'.CatalogShowRequest::PRODUCT_SORTS],
        ];
    }

    public function messages(): array
    {
        return ['module_id.exists' => 'Выберите модуль из каталога.'];
    }
}
