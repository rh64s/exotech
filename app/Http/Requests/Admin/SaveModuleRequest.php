<?php

namespace App\Http\Requests\Admin;

use App\Models\Module;
use App\Models\ModuleType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveModuleRequest extends FormRequest
{
    protected $errorBag = 'module-resource';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->productRules($this->route('module')),
            'module_type_id' => ['required', 'integer', Rule::exists('module_types', 'id')->whereNot('name', ModuleType::FRAME_NAME)],
            'body_zone_id' => ['nullable', 'integer', 'exists:body_zones,id'],
            'attachment_interface_id' => ['nullable', 'integer', 'exists:attachment_interfaces,id'],
        ];
    }

    /** @return array<string, mixed> */
    protected function productRules(?Module $module): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'weight_g' => ['required', 'integer', 'between:1,4294967295'],
            'image_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hidden_image_path' => ['nullable', 'string', Rule::in(array_filter([$module?->image_path]))],
            'characteristics_submitted' => ['sometimes', 'accepted'],
            'characteristics' => ['sometimes', 'array', 'list'],
            'characteristics.*' => ['required', 'array:characteristic_id,value'],
            'characteristics.*.characteristic_id' => ['required', 'integer', 'min:1', 'distinct'],
            'characteristics.*.value' => ['required'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'characteristics.*.characteristic_id.required' => 'Выберите характеристику.',
            'characteristics.*.characteristic_id.distinct' => 'Одну характеристику нельзя выбрать дважды.',
            'characteristics.*.value.required' => 'Введите значение характеристики.',
        ];
    }
}
