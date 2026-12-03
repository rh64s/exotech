<?php

namespace App\Http\Services;

use App\Enums\CharacteristicsType;
use App\Models\Characteristic;
use App\Models\Frame;
use App\Models\Module;
use App\Models\ModuleType;
use App\Models\Scheme;
use App\Models\SchemeModule;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /** @param array<string, mixed> $data */
    public function saveModule(array $data, ?Module $module = null): Module
    {
        return DB::transaction(function () use ($data, $module): Module {
            $module = $module === null ? new Module : Module::whereDoesntHave('frame')->lockForUpdate()->findOrFail($module->id);
            $characteristicValues = $this->characteristicValuesForSync($data);
            $module->fill([
                'module_type_id' => $data['module_type_id'],
                'body_zone_id' => $data['body_zone_id'] ?? null,
                'attachment_interface_id' => $data['attachment_interface_id'] ?? null,
            ]);

            if ($module->exists) {
                $this->ensureModuleChangeFits($module, (int) $data['weight_g']);
            }

            $this->saveProduct($module, $data);
            if ($characteristicValues !== null) {
                $module->characteristics()->sync($characteristicValues);
            }

            return $module;
        });
    }

    /** @param array<string, mixed> $data */
    public function saveFrame(array $data, ?Frame $frame = null): Frame
    {
        return DB::transaction(function () use ($data, $frame): Frame {
            $frame = $frame === null ? new Frame : Frame::lockForUpdate()->findOrFail($frame->id);
            $module = $frame->exists ? $frame->module()->lockForUpdate()->firstOrFail() : new Module;
            $characteristicValues = $this->characteristicValuesForSync($data);
            $limit = (int) $data['max_total_weight_g'];
            $weight = (int) $data['weight_g'];

            if ($frame->exists && $limit - $weight < $frame->max_total_weight_g - $module->weight_g) {
                $installedWeight = SchemeModule::query()
                    ->join('schemes', 'schemes.id', '=', 'scheme_modules.scheme_id')
                    ->join('modules', 'modules.id', '=', 'scheme_modules.module_id')
                    ->where('schemes.frame_id', $frame->id)
                    ->groupBy('scheme_modules.scheme_id')
                    ->selectRaw('SUM(modules.weight_g) as installed_weight')
                    ->orderByDesc('installed_weight')
                    ->value('installed_weight');

                if ($weight + (int) $installedWeight > $limit) {
                    throw ValidationException::withMessages([
                        'max_total_weight_g' => 'Новый лимит массы меньше массы одной из существующих сборок.',
                    ]);
                }
            }

            if (! $frame->exists) {
                $module->module_type_id = ModuleType::firstOrCreate(['name' => ModuleType::FRAME_NAME])->id;
            }
            $this->saveProduct($module, $data);
            if ($characteristicValues !== null) {
                $module->characteristics()->sync($characteristicValues);
            }
            $frame->module()->associate($module);
            $frame->fill([
                'support_type' => $data['support_type'],
                'max_total_weight_g' => $limit,
                'max_power_output' => $data['max_power_output'] ?? null,
            ])->save();

            return $frame;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, string|int|float|bool|null>>|null
     */
    private function characteristicValuesForSync(array $data): ?array
    {
        if (! isset($data['characteristics']) && ! isset($data['characteristics_submitted'])) {
            return null;
        }

        $rows = $data['characteristics'] ?? [];
        if ($rows === []) {
            return [];
        }

        $characteristics = Characteristic::query()
            ->whereKey(array_column($rows, 'characteristic_id'))
            ->orderBy('id')
            ->sharedLock()
            ->get()
            ->keyBy('id');

        $errors = [];
        $values = [];
        foreach ($rows as $index => $row) {
            $characteristicId = (int) $row['characteristic_id'];
            $characteristic = $characteristics->get($characteristicId);
            if ($characteristic === null) {
                $errors["characteristics.$index.characteristic_id"] = 'Выбранной характеристики больше нет в справочнике.';

                continue;
            }

            $type = $characteristic->data_type;
            $value = $row['value'];
            $rules = match ($type) {
                CharacteristicsType::String => ['string', 'max:16383'],
                CharacteristicsType::Integer => ['integer', 'between:-2147483648,2147483647'],
                CharacteristicsType::Float => ['numeric', 'between:-3.402823466e38,3.402823466e38'],
                CharacteristicsType::Boolean => ['boolean'],
            };
            if (Validator::make(['value' => $value], ['value' => ['bail', ...$rules]])->fails()) {
                $errors["characteristics.$index.value"] = 'Некорректное значение характеристики «'.$characteristic->name.'». Ожидается: '.$type->toString().'.';

                continue;
            }

            $values[$characteristicId] = [
                ...array_fill_keys(CharacteristicsType::valueColumns(), null),
                $type->valueColumn() => match ($type) {
                    CharacteristicsType::String => (string) $value,
                    CharacteristicsType::Integer => (int) $value,
                    CharacteristicsType::Float => (float) $value,
                    CharacteristicsType::Boolean => (bool) $value,
                },
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $values;
    }

    public function deleteFrame(Frame $frame): bool
    {
        return DB::transaction(function () use ($frame): bool {
            $frame = Frame::lockForUpdate()->findOrFail($frame->id);
            if (Scheme::whereBelongsTo($frame)->exists()) {
                throw ValidationException::withMessages(['frame' => 'Экзоскелет используется в существующих сборках.']);
            }

            $module = $frame->module;
            $frame->delete();

            return $this->deleteModule($module);
        });
    }

    public function deleteModule(Module $module): bool
    {
        return DB::transaction(function () use ($module): bool {
            $module = Module::whereDoesntHave('frame')->lockForUpdate()->findOrFail($module->id);
            if ($module->schemes()->exists()) {
                throw ValidationException::withMessages(['module' => 'Модуль используется в существующих сборках.']);
            }

            $module->characteristicValues()->delete();

            return (bool) $module->delete();
        });
    }

    private function ensureModuleChangeFits(Module $module, int $newWeight): void
    {
        if ($module->isDirty(['body_zone_id', 'attachment_interface_id']) && $module->schemes()->exists()) {
            throw ValidationException::withMessages([
                'attachment_interface_id' => 'Нельзя менять крепление или зону установленного модуля.',
            ]);
        }

        if ($newWeight <= $module->weight_g) {
            return;
        }

        $installationsOfModule = static fn ($query) => $query->where('module_id', $module->id);
        $schemes = Scheme::whereHas('installations', $installationsOfModule)
            ->withCount(['installations as affected_count' => $installationsOfModule])->with('frame.module')->get();
        foreach ($schemes as $scheme) {
            if ($scheme->totalWeightGrams() + $scheme->affected_count * ($newWeight - $module->weight_g) > $scheme->frame->max_total_weight_g) {
                throw ValidationException::withMessages(['weight_g' => 'Новая масса модуля превышает лимит одной из существующих сборок.']);
            }
        }
    }

    /** @param array<string, mixed> $data */
    private function saveProduct(Module $module, array $data): void
    {
        $module->fill([
            ...Arr::only($data, ['name', 'price', 'weight_g']),
            'description' => $data['description'] ?? null,
        ]);
        $module->save();

        $photo = $data['image_path'] ?? null;
        if ($photo !== null) {
            $path = $photo->store('modules', 'public');
            if ($path === false) {
                throw ValidationException::withMessages(['image_path' => 'Не удалось сохранить изображение.']);
            }
            $module->image_path = $path;
        } elseif (! isset($data['hidden_image_path'])) {
            $module->image_path = null;
        }

        if ($module->isDirty('image_path')) {
            $module->save();
        }
    }
}
