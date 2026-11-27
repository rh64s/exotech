<?php

namespace App\Http\Services;

use App\Enums\CharacteristicsType;
use App\Http\Resources\ModuleResource;
use App\Models\Module;
use App\Models\ModuleCharacteristic;
use App\Models\ModuleType;
use App\Models\Scheme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CatalogService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getFramesArray(array $filters): array
    {
        $frames = Module::query()->has('frame');

        return [
            'items' => Inertia::scroll(
                fn () => ModuleResource::collection(
                    $this->applyCatalogFilters(clone $frames, $filters)
                        ->when(
                            $filters['max_weight_g'] !== null,
                            fn (Builder $query) => $query->where('weight_g', '<=', $filters['max_weight_g']),
                        )
                        ->when(
                            $filters['min_total_weight_g'] !== null,
                            fn (Builder $query) => $query->whereHas(
                                'frame',
                                fn (Builder $frame) => $frame->where(
                                    'max_total_weight_g',
                                    '>=',
                                    $filters['min_total_weight_g'],
                                ),
                            ),
                        )
                        ->withAggregate('frame as frame_id', 'id')
                        ->with(['moduleType:id,name'])
                        ->orderBy('id')
                        ->simplePaginate(9)
                        ->withQueryString(),
                ),
            ),
            'types' => fn () => $this->catalogTypes($frames),
            'characteristic_options' => fn () => $this->characteristicOptions($frames),
            'price_bounds' => fn () => $this->priceBounds($frames),
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function getAssemblyContext(array $validated, Module $module): array
    {
        $scheme = Scheme::query()
            ->with([
                'frame.module',
                'frame.slots.bodyZone',
                'frame.slots.attachmentInterface',
                'installations.module',
            ])
            ->findOrFail((int) $validated['scheme_id']);
        Gate::authorize('update-scheme', $scheme);

        $slot = $scheme->frame->slots->firstWhere('id', $validated['slot_id']);

        abort_unless(
            $slot && $slot->compatibleModules()->whereKey($module->id)->exists(),
            404,
        );

        $installedCount = $scheme->installations
            ->where('frame_slot_id', $slot->id)
            ->count();
        $canAdd = $installedCount < $slot->quantity
            && $scheme->totalWeightGrams() + $module->weight_g <= $scheme->frame->max_total_weight_g;

        return [
            'scheme_id' => $scheme->id,
            'scheme_name' => $scheme->name,
            'slot_id' => $slot->id,
            'zone' => $slot->bodyZone->name,
            'interface' => $slot->attachmentInterface->name,
            'can_add' => $canAdd,
            'reason' => $installedCount >= $slot->quantity
                ? 'На этом креплении больше нет свободных мест.'
                : ($canAdd ? null : 'Модуль превысит допустимый вес сборки.'),
            'filters' => [
                'search' => $validated['search'] ?? '',
                'types' => array_map('intval', $validated['types'] ?? []),
                'characteristic_values' => array_values(array_map('intval', $validated['characteristic_values'] ?? [])),
                'min_price' => isset($validated['min_price']) ? (float) $validated['min_price'] : null,
                'max_price' => isset($validated['max_price']) ? (float) $validated['max_price'] : null,
                'sort' => $validated['sort'] ?? 'recommended',
            ],
        ];
    }

    /**
     * @param  Builder<Module>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Module>
     */
    private function applyCatalogFilters(Builder $query, array $filters): Builder
    {
        if (($filters['characteristic_values'] ?? []) !== []) {
            $this->filterByCharacteristics($query, $filters['characteristic_values']);
        }

        return $query
            ->when(
                $filters['types'] ?? [],
                fn (Builder $query, array $types) => $query->whereIn('module_type_id', $types),
            )
            ->when(
                ($filters['min_price'] ?? null) !== null,
                fn (Builder $query) => $query->where('price', '>=', $filters['min_price']),
            )
            ->when(
                ($filters['max_price'] ?? null) !== null,
                fn (Builder $query) => $query->where('price', '<=', $filters['max_price']),
            )
            ->when(
                ($filters['search'] ?? '') !== '',
                fn (Builder $query) => $query->whereLike('name', '%'.$filters['search'].'%'),
            );
    }

    /**
     * @param  Builder<Module>  $products
     * @return list<array{id: int, name: string, unit: string|null, values: list<array{id: int, label: string}>}>
     */
    public function characteristicOptions(Builder $products): array
    {
        $columns = [
            'characteristics.id as characteristic_id',
            'characteristics.name',
            'characteristics.unit',
            'characteristics.data_type',
            ...CharacteristicsType::valueColumns(),
        ];

        return array_values(ModuleCharacteristic::query()
            ->whereIn('module_id', (clone $products)->select('modules.id'))
            ->join('characteristics', 'characteristics.id', '=', 'module_characteristics.characteristic_id')
            ->toBase()
            ->select($columns)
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
                        ->filter(
                            fn (object $row): bool => $row->{$column} !== null
                                && ($type !== CharacteristicsType::String || trim($row->{$column}) !== ''),
                        )
                        ->sortBy(
                            $column,
                            $type === CharacteristicsType::String
                                ? SORT_NATURAL | SORT_FLAG_CASE
                                : SORT_NUMERIC,
                        )
                        ->map(fn (object $row): array => [
                            'id' => (int) $row->option_id,
                            'label' => $type === CharacteristicsType::Boolean
                                ? ((bool) $row->{$column} ? 'Да' : 'Нет')
                                : (string) $row->{$column},
                        ])
                        ->values()
                        ->all()),
                ];
            })
            ->filter(fn (array $option): bool => $option['values'] !== [])
            ->values()
            ->all());
    }

    /**
     * @param  Builder<Module>  $products
     * @param  list<int>  $optionIds
     */
    public function filterByCharacteristics(Builder $products, array $optionIds): void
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
     * @return Collection<int, ModuleType>
     */
    public function catalogTypes(Builder $products): Collection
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
    private function priceBounds(Builder $products): array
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
