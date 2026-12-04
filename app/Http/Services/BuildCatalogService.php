<?php

namespace App\Http\Services;

use App\Enums\FrameSupportType;
use App\Models\Module;
use App\Models\Scheme;
use App\Models\SchemeModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BuildCatalogService
{
    private const WEIGHT = '(base.weight_g + COALESCE(parts.weight_g, 0))';

    private const PRICE = 'ROUND(base.price + COALESCE(parts.price, 0), 2)';

    /** @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    public function pageData(array $validated): array
    {
        $moduleIds = $validated['module_ids'] ?? (isset($validated['module_id']) ? [$validated['module_id']] : []);
        $filters = [
            'search' => (string) ($validated['search'] ?? ''),
            'support_type' => $validated['support_type'] ?? null,
            'module_ids' => array_map(intval(...), $moduleIds),
            'max_weight_g' => isset($validated['max_weight_g']) ? (int) $validated['max_weight_g'] : null,
            'sort' => (string) ($validated['sort'] ?? 'name'),
        ];

        return [
            'filters' => $filters,
            'items' => Inertia::scroll(function () use ($filters) {
                $query = $this->catalogQuery();
                if ($filters['support_type'] !== null) {
                    $query->where('frames.support_type', $filters['support_type']);
                }
                if ($filters['search'] !== '') {
                    $pattern = '%'.$filters['search'].'%';
                    $query->where(fn (Builder $matches) => $matches
                        ->whereLike('schemes.name', $pattern)
                        ->orWhereLike('base.name', $pattern)
                        ->orWhereHas('modules', fn (Builder $modules) => $modules->whereLike('modules.name', $pattern)));
                }
                if ($filters['module_ids'] !== []) {
                    $query->whereHas('installations', fn (Builder $installed) => $installed->whereIn('module_id', $filters['module_ids']));
                }
                if ($filters['max_weight_g'] !== null) {
                    $query->whereRaw(self::WEIGHT.' <= ?', [$filters['max_weight_g']]);
                }
                match ($filters['sort']) {
                    'price_asc' => $query->orderBy('total_price'),
                    'price_desc' => $query->orderByDesc('total_price'),
                    'weight_asc' => $query->orderBy('total_weight_g'),
                    'weight_desc' => $query->orderByDesc('total_weight_g'),
                    default => $query->orderBy('schemes.name'),
                };

                return $query->orderBy('schemes.id')->simplePaginate(9)->withQueryString()
                    ->through(fn (Scheme $scheme): array => $this->cardData($scheme));
            }),
            'modules' => fn () => Module::query()->whereIn('id', SchemeModule::query()
                ->whereIn('scheme_id', Scheme::query()->published()->select('schemes.id'))
                ->select('module_id'))->orderBy('name')->get(['id', 'name']),
            'support_types' => FrameSupportType::options(),
        ];
    }

    /**
     * тут просто последние 3
     *
     * @return list<array<string, mixed>> */
    public function featured(): array
    {
        return $this->catalogQuery()->latest('schemes.id')->limit(3)->get()
            ->map(fn (Scheme $scheme): array => $this->cardData($scheme))->all();
    }

    /** @return array<string, mixed> */
    public function details(int $build): array
    {
        $scheme = $this->catalogQuery()->with('installations.frameSlot.bodyZone')->findOrFail($build);

        return [
            ...$this->cardData($scheme),
            'frame_module_id' => $scheme->frame->module_id,
            'installations' => $scheme->installations->map(fn (SchemeModule $part): array => [
                'id' => $part->id,
                'module_id' => $part->module_id,
                'name' => $part->module->name,
                'image_url' => $part->module->imageUrl(),
                'zone' => $part->frameSlot->bodyZone->name,
            ])->all(),
        ];
    }

    /** @return Builder<Scheme> */
    private function catalogQuery(): Builder
    {
        $parts = DB::table('scheme_modules')
            ->join('modules', 'modules.id', '=', 'scheme_modules.module_id')
            ->select('scheme_modules.scheme_id')
            ->selectRaw('SUM(modules.weight_g) AS weight_g, SUM(modules.price) AS price')
            ->groupBy('scheme_modules.scheme_id');

        return Scheme::query()->published()
            ->join('frames', 'frames.id', '=', 'schemes.frame_id')
            ->join('modules as base', 'base.id', '=', 'frames.module_id')
            ->leftJoinSub($parts, 'parts', 'parts.scheme_id', '=', 'schemes.id')
            ->select('schemes.*', 'base.name as frame_name')
            ->selectRaw(self::WEIGHT.' AS total_weight_g, '.self::PRICE.' AS total_price')
            ->with(['frame.module.moduleType:id,name', 'installations.module:id,name,image_path']);
    }

    /** @return array<string, mixed> */
    private function cardData(Scheme $scheme): array
    {
        $frameModule = $scheme->frame->module;

        return [
            'id' => $scheme->id,
            'name' => $scheme->name,
            'description' => $scheme->description,
            'frame_name' => $scheme->getAttribute('frame_name'),
            'frame_image_url' => $frameModule->imageUrl(),
            'type' => $frameModule->moduleType->name,
            'support_type' => $scheme->frame->support_type->value,
            'support_type_label' => $scheme->frame->support_type->toString(),
            'total_weight_g' => (int) $scheme->getAttribute('total_weight_g'),
            'total_price' => (float) $scheme->getAttribute('total_price'),
            'modules' => $scheme->installations->groupBy('module_id')->values()
                ->map(fn ($parts): array => [
                    'id' => $parts->first()->module->id,
                    'name' => $parts->first()->module->name,
                    'image_url' => $parts->first()->module->imageUrl(),
                    'quantity' => $parts->count(),
                ])->all(),
        ];
    }
}
