<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customer_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('message');
            $table->boolean('public_consent')->default(false);
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED', 'HIDDEN'])->default('PENDING');
            $table->foreignId('moderated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('moderated_at')->nullable();
            // Stable demo identifier also prevents synthetic feedback leaking into production.
            $table->string('demo_key', 80)->nullable()->unique();
            $table->timestamps();
            $table->index(['status', 'public_consent', 'moderated_at'], 'feedback_public_visibility');
            $table->index(['user_id', 'created_at']);
        });
        DB::statement('ALTER TABLE customer_feedback ADD CONSTRAINT customer_feedback_rating_check CHECK (rating BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        throw new RuntimeException('Customer feedback must be retained. Use an owner-approved forward migration.');
    }
};
