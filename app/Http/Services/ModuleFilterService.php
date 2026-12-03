<?php

namespace App\Http\Services;

use App\Enums\CharacteristicsType;
use App\Models\Module;
use App\Models\ModuleCharacteristic;
use App\Models\ModuleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ModuleFilterService
{
    /**
     * @param  array<string, mixed>  $validated
     * @return FrameFilters
     */
    public function frameFilters(array $validated): array
    {
        return [
            ...$this->productFilters($validated),
            'support_type' => $validated['support_type'] ?? null,
            'max_weight_g' => isset($validated['max_weight_g']) ? (int) $validated['max_weight_g'] : null,
            'min_total_weight_g' => isset($validated['min_total_weight_g']) ? (int) $validated['min_total_weight_g'] : null,
            'sort' => (string) ($validated['sort'] ?? 'catalog'),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return ConstructorFilters
     */
    public function constructorFilters(array $validated): array
    {
        return [
            ...$this->productFilters($validated),
            'sort' => (string) ($validated['sort'] ?? 'name'),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return ProductFilters
     */
    private function productFilters(array $validated): array
    {
        return [
            'search' => (string) ($validated['search'] ?? ''),
            'types' => array_values(array_map('intval', $validated['types'] ?? [])),
            'characteristic_values' => array_values(array_map('intval', $validated['characteristic_values'] ?? [])),
            'min_price' => isset($validated['min_price']) ? (float) $validated['min_price'] : null,
            'max_price' => isset($validated['max_price']) ? (float) $validated['max_price'] : null,
        ];
    }

    /**
     * @param  Builder<Module>  $frames
     * @param  FrameFilters  $filters
     * @return Builder<Module>
     */
    public function applyFrameFilters(Builder $frames, array $filters): Builder
    {
        $this->applyProductFilters($frames, $filters);

        $frames
            ->when($filters['search'] !== '', fn (Builder $query) => $query->whereLike('modules.name', '%'.$filters['search'].'%'))
            ->when($filters['support_type'] !== null, fn (Builder $query) => $query->whereRelation('frame', 'support_type', $filters['support_type']))
            ->when($filters['max_weight_g'] !== null, fn (Builder $query) => $query->where('modules.weight_g', '<=', $filters['max_weight_g']))
            ->when($filters['min_total_weight_g'] !== null, fn (Builder $query) => $query->whereHas(
                'frame',
                fn (Builder $frame) => $frame->where('max_total_weight_g', '>=', $filters['min_total_weight_g']),
            ));

        return $this->sortProducts($frames, $filters['sort']);
    }

    /**
     * @param  Builder<Module>  $modules
     * @param  ConstructorFilters  $filters
     * @return Builder<Module>
     */
    public function applyConstructorFilters(Builder $modules, array $filters): Builder
    {
        $this->applyProductFilters($modules, $filters);
        $this->applyConstructorSearch($modules, $filters['search']);

        return $this->sortProducts($modules, $filters['sort']);
    }

    /**
     * @param  Builder<Module>  $modules
     * @return Builder<Module>
     */
    public function sortProducts(Builder $modules, string $sort): Builder
    {
        match ($sort) {
            'price_asc' => $modules->orderBy('modules.price'),
            'price_desc' => $modules->orderByDesc('modules.price'),
            'weight_asc' => $modules->orderBy('modules.weight_g'),
            'weight_desc' => $modules->orderByDesc('modules.weight_g'),
            'name' => $modules->orderBy('modules.name'),
            default => $modules,
        };

        return $modules->orderBy('modules.id');
    }

    /**
     * @param  Builder<Module>  $products
     * @param  ProductFilters  $filters
     */
    private function applyProductFilters(Builder $products, array $filters): void
    {
        if ($filters['characteristic_values'] !== []) {
            $this->filterByCharacteristics($products, $filters['characteristic_values']);
        }

        if ($filters['types'] !== []) {
            $products->whereIn('modules.module_type_id', $filters['types']);
        }

        if ($filters['min_price'] !== null) {
            $products->where('modules.price', '>=', $filters['min_price']);
        }

        if ($filters['max_price'] !== null) {
            $products->where('modules.price', '<=', $filters['max_price']);
        }
    }

    /** @param Builder<Module> $modules */
    private function applyConstructorSearch(Builder $modules, string $term): void
    {
        $term = trim($term);
        if ($term === '') {
            return;
        }

        $pattern = '%'.$term.'%';
        $integer = filter_var($term, FILTER_VALIDATE_INT, [
            'flags' => FILTER_NULL_ON_FAILURE,
            'options' => ['min_range' => -2147483648, 'max_range' => 2147483647],
        ]);
        $decimal = is_numeric($term) && is_finite((float) $term) ? (float) $term : null;

        $modules->where(fn (Builder $search) => $search
            ->whereLike('modules.name', $pattern)
            ->orWhereLike('modules.description', $pattern)
            ->orWhereHas('moduleType', fn (Builder $type) => $type->whereLike('module_types.name', $pattern))
            ->orWhereHas('characteristics', fn (Builder $characteristics) => $characteristics->where(
                function (Builder $values) use ($pattern, $integer, $decimal): void {
                    $values->whereLike('characteristics.name', $pattern)
                        ->orWhereLike('characteristics.unit', $pattern)
                        ->orWhere(fn (Builder $text) => $text
                            ->where('characteristics.data_type', CharacteristicsType::String->value)
                            ->whereLike('module_characteristics.value_string', $pattern));

                    foreach ([[$integer, CharacteristicsType::Integer], [$decimal, CharacteristicsType::Float]] as [$number, $type]) {
                        if ($number !== null) {
                            $values->orWhere(fn (Builder $numeric) => $numeric
                                ->where('characteristics.data_type', $type->value)
                                ->where('module_characteristics.'.$type->valueColumn(), $number));
                        }
                    }
                },
            )));
    }

    /**
     * @param  Builder<Module>  $products
     * @param  list<int>  $optionIds
     */
    private function filterByCharacteristics(Builder $products, array $optionIds): void
    {
        $options = ModuleCharacteristic::query()
            ->whereIn('module_id', (clone $products)->select('modules.id'))
            ->whereKey($optionIds)
            ->with('characteristic:id,data_type')
            ->get(['id', 'characteristic_id']);

        if ($options->count() !== count($optionIds)) {
            $products->whereRaw('1 = 0');

            return;
        }

        foreach ($options->groupBy('characteristic_id') as $id => $values) {
            $column = $values->first()->characteristic->data_type->valueColumn();

            $products->whereHas(
                'characteristics',
                fn (Builder $query) => $query
                    ->whereKey($id)
                    ->whereIn(
                        'module_characteristics.'.$column,
                        ModuleCharacteristic::query()
                            ->whereKey($values->modelKeys())
                            ->select($column),
                    ),
            );
        }
    }

    /**
     * @param  Builder<Module>  $products
     * @return list<array{id: int, name: string, unit: string|null, values: list<array{id: int, label: string}>}>
     */
    public function characteristicOptions(Builder $products): array
    {
        return array_values(ModuleCharacteristic::query()
            ->whereIn('module_id', (clone $products)->select('modules.id'))
            ->join('characteristics', 'characteristics.id', '=', 'module_characteristics.characteristic_id')
            ->toBase()
            ->select([
                'characteristics.id as characteristic_id',
                'characteristics.name',
                'characteristics.unit',
                'characteristics.data_type',
                ...CharacteristicsType::valueColumns(),
            ])
            ->selectRaw('MIN(module_characteristics.id) as option_id')
            ->groupBy(
                'characteristics.id',
                'characteristics.name',
                'characteristics.unit',
                'characteristics.data_type',
                ...CharacteristicsType::valueColumns(),
            )
            ->orderBy('characteristics.name')
            ->orderBy('option_id')
            ->get()
            ->groupBy('characteristic_id')
            ->map(function ($rows): array {
                $characteristic = $rows->first();
                $type = CharacteristicsType::from($characteristic->data_type);
                $column = $type->valueColumn();

                return [
                    'id' => (int) $characteristic->characteristic_id,
                    'name' => (string) $characteristic->name,
                    'unit' => $characteristic->unit !== null ? (string) $characteristic->unit : null,
                    'values' => array_values($rows
                        ->filter(fn (object $row): bool => $row->{$column} !== null
                            && ($type !== CharacteristicsType::String || trim($row->{$column}) !== ''))
                        ->sortBy($column, $type === CharacteristicsType::String ? SORT_NATURAL | SORT_FLAG_CASE : SORT_NUMERIC)
                        ->map(fn (object $row): array => [
                            'id' => (int) $row->option_id,
                            'label' => $type === CharacteristicsType::Boolean
                                ? ((bool) $row->{$column} ? 'Да' : 'Нет')
                                : (string) $row->{$column},
                        ])
                        ->all()),
                ];
            })
            ->filter(fn (array $option): bool => $option['values'] !== [])
            ->all());
    }

    /**
     * @param  Builder<Module>  $products
     * @return Collection<int, ModuleType>
     */
    public function types(Builder $products): Collection
    {
        return ModuleType::query()
            ->whereIn('id', (clone $products)->select('module_type_id'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @param  Builder<Module>  $products
     * @return array{min: float|null, max: float|null}
     */
    public function priceBounds(Builder $products): array
    {
        $bounds = (clone $products)
            ->toBase()
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        return [
            'min' => isset($bounds->min_price) ? (float) $bounds->min_price : null,
            'max' => isset($bounds->max_price) ? (float) $bounds->max_price : null,
        ];
    }
}
