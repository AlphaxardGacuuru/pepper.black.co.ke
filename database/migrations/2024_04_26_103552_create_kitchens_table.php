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
        Schema::create('kitchens', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid("user_id")
                ->constrained()
                ->onUpdate("cascade")
                ->onDelete("cascade");
            $table->string("name");
            $table->string("slug")->unique();
            $table->string("location");
            $table->string("phone");
            $table->text("description")->nullable();
            $table->decimal("delivery_fee", 12, 2)->default(0);
            $table->boolean("is_open")->default(true);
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
        Schema::dropIfExists('kitchens');
    }
};
