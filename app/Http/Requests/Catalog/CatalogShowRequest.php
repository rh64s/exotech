<?php

namespace App\Http\Requests\Catalog;

use App\Enums\FrameSupportType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogShowRequest extends FormRequest
{
    public const PRODUCT_SORTS = 'name,price_asc,price_desc,weight_asc,weight_desc';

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
            'types' => ['sometimes', 'array', 'list', 'max:50'],
            'types.*' => ['integer', 'exists:module_types,id'],
            'characteristic_values' => ['sometimes', 'array', 'list', 'max:50'],
            'characteristic_values.*' => ['required', 'integer', 'min:1', 'distinct'],
            'search' => ['nullable', 'string', 'max:100'],
            'min_price' => ['bail', 'nullable', 'numeric', 'min:0'],
            'max_price' => ['bail', 'nullable', 'numeric', 'min:0', ...(is_numeric($this->input('min_price')) ? ['gte:min_price'] : [])],
            ...match (true) {
                $this->routeIs('catalog.frames') => [
                    'support_type' => ['nullable', Rule::enum(FrameSupportType::class)],
                    'max_weight_g' => ['nullable', 'integer', 'min:0'],
                    'min_total_weight_g' => ['nullable', 'integer', 'min:0'],
                    'sort' => ['nullable', 'in:catalog,'.self::PRODUCT_SORTS],
                ],
                $this->routeIs('catalog.builds.index') => [
                    'support_type' => ['nullable', Rule::enum(FrameSupportType::class)],
                    'module_ids' => ['sometimes', 'array', 'list', 'max:50'],
                    'module_ids.*' => ['bail', 'required', 'integer', 'distinct', 'exists:modules,id'],
                    'module_id' => ['nullable', 'integer', 'exists:modules,id'],
                    'max_weight_g' => ['nullable', 'integer', 'min:0'],
                    'sort' => ['nullable', 'in:'.self::PRODUCT_SORTS],
                ],
                $this->routeIs('schemes.index', 'schemes.destroy') => [
                    'sort' => ['nullable', 'in:newest,oldest,name'],
                ],
                $this->routeIs('schemes.show', 'schemes.remove') => [
                    'sort' => ['nullable', 'in:'.self::PRODUCT_SORTS],
                    'active_slot' => ['nullable', 'integer', 'exists:frame_slots,id'],
                ],
                $this->routeIs('modules.show') => [
                    'sort' => ['nullable', 'in:'.self::PRODUCT_SORTS],
                    'active_slot' => ['nullable', 'integer', 'min:1'],
                    'preview_slot' => ['nullable', 'integer', 'min:1'],
                    'scheme_id' => ['sometimes', 'required_with:slot_id', 'integer', 'exists:schemes,id'],
                    'slot_id' => ['sometimes', 'required_with:scheme_id', 'integer', 'exists:frame_slots,id'],
                ],
                default => [],
            },
        ];
    }

    protected function getRedirectUrl(): string
    {
        $previous = parent::getRedirectUrl();

        if (! $this->isMethod('GET') || ! $this->routeIs('catalog.frames', 'catalog.builds.index', 'schemes.index', 'schemes.show', 'modules.show')) {
            return $previous;
        }

        $previousRequest = Request::create($previous);

        return $previousRequest->url() === $this->url() && $previousRequest->fullUrl() !== $this->fullUrl()
            ? $previous
            : $this->url();
    }
}
