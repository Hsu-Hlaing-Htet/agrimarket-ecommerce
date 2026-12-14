<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('delivery_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('offered_by_admin_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['PENDING', 'ACCEPTED', 'REJECTED', 'EXPIRED', 'COMPLETED', 'FAILED'])->default('PENDING');
            $table->timestamp('offered_at');
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('active_order_id')->nullable()->storedAs("CASE WHEN status IN ('PENDING','ACCEPTED') THEN order_id ELSE NULL END");
            $table->unsignedBigInteger('active_agent_id')->nullable()->storedAs("CASE WHEN status IN ('PENDING','ACCEPTED') THEN agent_id ELSE NULL END");
            $table->timestamps();
            $table->unique('active_order_id', 'delivery_assignments_one_active_order');
            $table->unique('active_agent_id', 'delivery_assignments_one_active_agent');
            $table->index(['agent_id', 'status', 'expires_at']);
            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_assignments');
    }
};
