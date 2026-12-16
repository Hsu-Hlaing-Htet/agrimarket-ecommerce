<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->foreignId('changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->index(['order_id', 'created_at', 'id'], 'order_history_chronology');
            $table->index(['order_id', 'to_status'], 'order_history_stage');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Order status history must be retained. Use a reviewed forward migration.');
    }
};
