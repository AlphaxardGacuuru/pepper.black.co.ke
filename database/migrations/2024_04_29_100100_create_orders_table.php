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
        Schema::create('orders', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kitchen_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            // The signed-in customer who placed the order; guests have none.
            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained()
                ->onUpdate('cascade')
                ->nullOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->string('house_number');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->string('payment_method')->default('cash');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->timestamp('paid_at')->nullable();
            // Who moved the order through each step, and when: picked it up
            // (new → preparing), prepared it (sent out or ready to collect),
            // delivered it, or cancelled it, and who last marked it paid.
            foreach (['picked', 'prepared', 'delivered', 'cancelled', 'paid'] as $step) {
                if ($step !== 'paid') {
                    $table->timestamp("{$step}_at")->nullable();
                }

                $table->foreignUuid("{$step}_by")
                    ->nullable()
                    ->constrained('users')
                    ->onUpdate('cascade')
                    ->nullOnDelete();
            }
            $table->timestamps();

            $table->unique(['kitchen_id', 'number']);
            $table->index(['kitchen_id', 'status']);
            $table->index(['kitchen_id', 'delivered_at']);
        });

        Schema::create('order_items', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignUuid('menu_item_id')
                ->nullable()
                ->constrained()
                ->onUpdate('cascade')
                ->nullOnDelete();
            $table->string('name');
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 12, 2);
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
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
