<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $duplicate = DB::table('module_characteristics')
            ->select('module_id', 'characteristic_id')
            ->groupBy('module_id', 'characteristic_id')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate !== null) {
            throw new RuntimeException(
                "Resolve duplicate values for module {$duplicate->module_id}, characteristic {$duplicate->characteristic_id} before adding the unique index.",
            );
        }

        Schema::table('module_characteristics', function (Blueprint $table): void {
            $table->unique(['module_id', 'characteristic_id'], 'module_characteristics_module_characteristic_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('module_characteristics', function (Blueprint $table): void {
            $table->dropUnique('module_characteristics_module_characteristic_unique');
        });
    }
};
