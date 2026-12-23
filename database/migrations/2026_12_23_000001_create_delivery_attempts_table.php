<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('delivery_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivery_assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('failed_by')->constrained('users')->restrictOnDelete();
            $table->string('from_status', 32);
            $table->text('reason');
            $table->timestamp('failed_at');
            $table->foreignId('return_confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('return_confirmed_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('resolution', 16)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'failed_at']);
            $table->index(['delivery_assignment_id', 'failed_at']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Delivery attempt history must be retained. Use a reviewed forward migration.');
    }
};
