<?php

namespace App\Http\Requests\Admin;

use App\Enums\FrameSupportType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class SaveFrameRequest extends SaveModuleRequest
{
    protected $errorBag = 'frame-resource';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->productRules($this->route('frame')?->module),
            'support_type' => ['required', Rule::enum(FrameSupportType::class)],
            'max_total_weight_g' => ['required', 'integer', 'between:1,4294967295', 'gte:weight_g'],
            'max_power_output' => ['nullable', 'integer', 'between:0,4294967295'],
        ];
    }
}
