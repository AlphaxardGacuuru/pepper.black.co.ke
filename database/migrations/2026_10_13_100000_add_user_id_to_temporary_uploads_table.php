<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Record who uploaded each temporary file, so only they can delete it
     * or attach it to a record.
     */
    public function up(): void
    {
        Schema::table('temporary_uploads', function (Blueprint $table) {
            $table->foreignUuid('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('temporary_uploads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
