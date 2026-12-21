<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which channels (in app, push, email) each notification category
     * arrives on, keyed by category; anything missing uses its default.
     */
    public function up(): void
    {
        Schema::table('users', function(Blueprint $table) {
            $table->json('notification_preferences')
                ->nullable()
                ->after('settings');
        });
    }

    public function down(): void
    {
        Schema::table('users', function(Blueprint $table) {
            $table->dropColumn('notification_preferences');
        });
    }
};
