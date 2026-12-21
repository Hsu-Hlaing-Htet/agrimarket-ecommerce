<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('name', 160);
            $table->string('email', 254);
            $table->string('phone', 32);
            $table->string('subject', 200);
            $table->text('message');
            $table->uuid('submission_token')->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Contact inquiries are retained; this migration cannot delete their records.');
    }
};
