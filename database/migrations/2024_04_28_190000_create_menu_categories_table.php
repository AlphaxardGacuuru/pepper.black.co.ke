<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The headings on a kitchen's menu (Main course, Drinks), in the owner's
 * order, and subcategories one level under them (Rice under Main course).
 * Names are unique among their siblings, so "Rice" can sit under both
 * Breakfast and Main course.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kitchen_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignUuid('parent_id')
                ->nullable()
                ->constrained('menu_categories')
                ->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->unique(['kitchen_id', 'parent_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_categories');
    }
};
