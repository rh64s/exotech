<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->unsignedSmallInteger('height_cm');
            $table->unsignedSmallInteger('weight_kg')->nullable();
            $table->unsignedSmallInteger('inseam_cm')->nullable();
            $table->unsignedSmallInteger('torso_length_cm')->nullable();
            $table->unsignedSmallInteger('waist_circumference_cm')->nullable();
            $table->unsignedSmallInteger('shoulder_width_cm')->nullable();
            $table->unsignedSmallInteger('hip_circumference_cm')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
