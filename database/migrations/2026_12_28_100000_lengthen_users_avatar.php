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
        Schema::table('users', function(Blueprint $table) {
            // Photo links (Unsplash, Google) run past 255 characters.
            $table->string('avatar', 1024)
                ->default('avatars/male-avatar.png')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function(Blueprint $table) {
            $table->string('avatar')
                ->default('avatars/male-avatar.png')
                ->change();
        });
    }
};
