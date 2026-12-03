<?php

namespace Database\Seeders\MoreRealistic;

use App\Http\Services\SchemeService;
use App\Models\FrameSlot;
use App\Models\Module;
use App\Models\Scheme;
use Illuminate\Database\Seeder;

class SchemeModuleSeeder extends Seeder
{
    public function run(SchemeService $schemeService): void
    {
        $modules = Module::whereDoesntHave('frame')->get()->keyBy('name');
        $templates = Scheme::where('official', true)->whereNull('user_id')->whereIn('name', array_keys(SchemeSeeder::TEMPLATES))
            ->with('frame.slots')->get()->keyBy('name');

        foreach (SchemeSeeder::TEMPLATES as $name => [, , $parts]) {
            $scheme = $templates[$name];
            if ($scheme->completed) {
                continue;
            }

            foreach ($parts as $moduleName => $quantity) {
                $module = $modules[$moduleName];
                $slot = $scheme->frame->slots->firstOrFail(fn (FrameSlot $slot): bool => $slot->body_zone_id === $module->body_zone_id
                    && $slot->attachment_interface_id === $module->attachment_interface_id);
                $installed = $scheme->installations()->where('frame_slot_id', $slot->id)->where('module_id', $module->id)->count();

                for ($i = $installed; $i < $quantity; $i++) {
                    $schemeService->install($scheme, $slot->id, $module->id);
                }
            }
            $scheme->update(['completed' => true]);
        }
    }
}
