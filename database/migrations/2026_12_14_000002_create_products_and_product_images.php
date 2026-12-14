<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farmer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 200)->unique();
            $table->text('description');
            $table->decimal('price_mmk_per_kg', 14, 0);
            $table->decimal('stock_kg', 12, 2);
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->softDeletes();
            $table->timestamps();
            $table->index(['farmer_id', 'status']);
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('path');
            $table->boolean('is_main')->default(false);
            $table->unsignedTinyInteger('position');
            $table->timestamps();
            $table->unique(['product_id', 'position']);
        });
    }
    public function down(): void { Schema::dropIfExists('product_images'); Schema::dropIfExists('products'); }
};
