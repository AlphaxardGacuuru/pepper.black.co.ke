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
        // Each kitchen chooses delivery, pickup or both. Kitchens so far
        // only delivered.
        Schema::table('kitchens', function (Blueprint $table) {
            $table->boolean('offers_delivery')
                ->default(true)
                ->after('delivery_fee');
            $table->boolean('offers_pickup')
                ->default(false)
                ->after('offers_delivery');
        });

        // How the customer gets the order, and the platform's service fee
        // (the super admin's setting when it was placed). Pickup orders
        // have no house number.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fulfilment')
                ->default('delivery')
                ->after('payment_method');
            $table->decimal('service_fee', 12, 2)
                ->default(0)
                ->after('delivery_fee');
            $table->string('house_number')
                ->nullable()
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['fulfilment', 'service_fee']);
            $table->string('house_number')
                ->nullable(false)
                ->change();
        });

        Schema::table('kitchens', function (Blueprint $table) {
            $table->dropColumn(['offers_delivery', 'offers_pickup']);
        });
    }
};
