<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY account_status ENUM('ACTIVE','SUSPENDED','BANNED') NOT NULL DEFAULT 'ACTIVE'");
        Schema::create('farmer_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('farm_name', 160);
            $table->string('state_region', 100);
            $table->string('township', 100);
            $table->text('farm_address');
            $table->decimal('farm_size_acres', 12, 4);
            $table->string('farm_type', 100);
            $table->json('main_products');
            $table->string('village_ward', 160)->nullable();
            $table->string('ownership_type', 20)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('kyc_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farmer_id')->constrained('users')->restrictOnDelete();
            $table->json('farm_snapshot');
            $table->text('personal_snapshot');
            $table->text('nrc_number');
            $table->string('document_path');
            $table->string('farm_photo_path')->nullable();
            $table->enum('status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING');
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['farmer_id', 'id']);
            $table->index(['status', 'created_at']);
        });
        Schema::create('farmer_account_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farmer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->string('previous_status', 20);
            $table->string('new_status', 20);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Farmer verification history must be preserved. Use a reviewed forward migration.');
    }
};
