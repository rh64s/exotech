<?php

use App\Enums\CharacteristicsType;
use App\Enums\FrameSupportType;
use App\Enums\OrderStatus;
use App\Http\Resources\ModuleResource;
use App\Models\Characteristic;
use App\Models\Module;
use App\Models\Order;
use App\Models\Scheme;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Faker\ModuleCharacteristicSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

test('body zones have no parent column', function () {
    expect(Schema::hasColumn('body_zones', 'parent_id'))->toBeFalse();
});

test('database seeder fills the database consistently', function () {
    $this->seed(DatabaseSeeder::class);

    $applicationTables = [
        'roles', 'users', 'attachment_interfaces', 'body_zones', 'module_types',
        'modules', 'characteristics', 'module_characteristics', 'frames', 'frame_slots',
        'schemes', 'scheme_modules', 'orders', 'chats', 'messages', 'notifications',
    ];
    $counts = [];
    foreach ($applicationTables as $table) {
        $counts[$table] = DB::table($table)->count();
        $this->assertGreaterThanOrEqual(10, $counts[$table], "Not enough demo records in $table");
    }

    expect(Module::has('frame')->whereRelation('moduleType', 'name', 'Экзоскелет')->count())->toBeGreaterThanOrEqual(10)
        ->and(Scheme::published()->count())->toBeGreaterThanOrEqual(10)
        ->and(Module::whereDoesntHave('frame')->whereNull('attachment_interface_id')->count())->toBe(0)
        ->and(
            Characteristic::query()->get()
                ->every(fn (Characteristic $characteristic): bool => $characteristic->data_type instanceof CharacteristicsType)
        )->toBeTrue()
        ->and(
            Order::query()->get()
                ->every(fn (Order $order): bool => $order->status instanceof OrderStatus)
        )->toBeTrue();

    $this->seed(DatabaseSeeder::class);

    foreach ($counts as $table => $count) {
        $this->assertDatabaseCount($table, $count);
    }
});

test('demo schemes share a frame but not its occupancy', function () {
    $this->seed(DatabaseSeeder::class);

    $scheme = Scheme::published()->where('name', 'Поддержка в работе')->sole();

    $schemeModules = DB::table('scheme_modules')
        ->where('scheme_id', $scheme->id)
        ->get();

    expect($schemeModules)->toHaveCount(2)
        ->and($schemeModules->pluck('module_id')->unique())->toHaveCount(1)
        ->and($schemeModules->pluck('frame_slot_id')->unique()->sole())->toBe($scheme->frame->slots()->where('quantity', 2)->sole()->id)
        ->and(Scheme::where('frame_id', $scheme->frame_id)->doesntHave('modules')->count())->toBe(1);
});

test('demo builds cover all three support types without a duplicate characteristic', function () {
    $this->seed(DatabaseSeeder::class);

    $types = Scheme::published()->with('frame')->get()->map(fn (Scheme $scheme): string => $scheme->frame->support_type->value)
        ->unique()->sort()->values()->all();

    expect($types)->toBe(collect(FrameSupportType::cases())->pluck('value')->sort()->values()->all());
    $this->assertDatabaseMissing('characteristics', ['name' => 'Режим поддержки']);
});

test('all supplied demo photos are mapped to the matching module or frame', function () {
    $this->seed(DatabaseSeeder::class);

    $imagePaths = Module::query()->whereNotNull('image_path')->pluck('image_path', 'name')->all();
    expect($imagePaths)->toMatchArray([
        'Рама «Смена»' => 'modules/examples/exo1.png',
        'Рама «Шаг»' => 'modules/examples/exo2.png',
        'Рама «Контур»' => 'modules/examples/exo3.png',
        'Рама «Вектор»' => 'modules/examples/exo4.png',
        'Контейнер' => 'modules/examples/container.png',
        'Наручный фонарь' => 'modules/examples/flashlight1.png',
        'Компактный фонарь' => 'modules/examples/flashlight2.png',
    ]);
    Storage::disk('public')->assertExists(array_values($imagePaths));
});

test('faker stores a characteristic in only its matching column', function (CharacteristicsType $type, string $column) {
    $module = Module::factory()->create();
    $characteristic = Characteristic::factory()->create(['data_type' => $type]);

    $this->seed(ModuleCharacteristicSeeder::class);

    $pivot = $module->characteristics()->whereKey($characteristic->id)->sole()->pivot;
    $values = $pivot->only(['value_string', 'value_int', 'value_float', 'value_bool']);
    expect(array_keys(array_filter($values, fn (mixed $value): bool => $value !== null)))->toBe([$column]);
})->with([
    [CharacteristicsType::String, 'value_string'],
    [CharacteristicsType::Integer, 'value_int'],
    [CharacteristicsType::Float, 'value_float'],
    [CharacteristicsType::Boolean, 'value_bool'],
]);

test('catalog exposes realistic characteristic values including false', function () {
    $this->seed(DatabaseSeeder::class);

    $pocket = Module::with('characteristics')->where('name', 'Карман для инструмента')->sole();
    $resource = (new ModuleResource($pocket))->resolve();
    $values = $resource['characteristics']->pluck('value', 'name');

    expect($values['Съёмная подкладка'])->toBe('Нет')
        ->and($resource['weight_g'])->toBe(450);
});
