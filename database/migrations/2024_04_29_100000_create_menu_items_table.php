<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('menu_items', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kitchen_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignUuid('menu_category_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            // An upload's path on the public disk, or a photo picked from
            // Unsplash as its link (Unsplash's terms: shown from there and
            // its photographer credited).
            $table->string('image', 1024)->nullable();
            $table->json('image_credit')->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('menu_items');
    }
};
