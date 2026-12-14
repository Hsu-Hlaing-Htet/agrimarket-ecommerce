<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('delivery_fees', function (Blueprint $table): void {
            $table->unsignedBigInteger('id')->primary();
            $table->decimal('amount_mmk', 12, 0);
            $table->timestamps();
        });
        DB::table('delivery_fees')->insert([
            'id' => 1,
            'amount_mmk' => 2000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::statement('ALTER TABLE delivery_fees ADD CONSTRAINT delivery_fees_singleton_check CHECK (id = 1 AND amount_mmk >= 0)');

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('farmer_id')->constrained('users')->restrictOnDelete();
            $table->uuid('checkout_token')->unique();
            $table->enum('status', ['PENDING', 'CONFIRMED', 'PACKING', 'READY_FOR_PICKUP', 'ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'REJECTED', 'CANCELLED', 'DELIVERY_FAILED'])->default('PENDING');
            $table->enum('payment_method', ['COD', 'MOCK_ONLINE']);
            $table->decimal('subtotal_mmk', 14, 0);
            $table->decimal('delivery_fee_mmk', 12, 0);
            $table->decimal('total_mmk', 14, 0);
            $table->string('customer_name', 240);
            $table->string('customer_phone', 32);
            $table->text('delivery_address');
            $table->string('delivery_township', 100);
            $table->string('farmer_name', 240);
            $table->string('farmer_phone', 32);
            $table->text('pickup_address');
            $table->string('pickup_township', 100);
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamps();
            $table->index(['farmer_id', 'status']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name', 160);
            $table->decimal('unit_price_mmk_per_kg', 14, 0);
            $table->decimal('quantity_kg', 12, 2);
            $table->decimal('subtotal_mmk', 14, 0);
            $table->timestamps();
            $table->unique(['order_id', 'product_id']);
            $table->index(['product_id', 'order_id']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->enum('method', ['COD', 'MOCK_ONLINE']);
            $table->enum('status', ['PENDING', 'PAID', 'FAILED', 'CANCELLED', 'REFUNDED'])->default('PENDING');
            $table->decimal('amount_mmk', 14, 0);
            $table->string('reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('delivery_fees');
    }
};
