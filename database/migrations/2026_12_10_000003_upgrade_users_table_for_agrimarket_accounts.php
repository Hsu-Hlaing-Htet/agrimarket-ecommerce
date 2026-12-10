<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('name', 'first_name');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('last_name', 120)->nullable()->after('first_name');
            $table->string('phone', 32)->nullable()->after('email');
            $table->text('address')->nullable()->after('phone');
            $table->string('township', 100)->nullable()->after('address');
            $table->enum('role', ['CUSTOMER', 'FARMER', 'ADMIN', 'DELIVERY_AGENT'])
                ->default('CUSTOMER')
                ->after('township');
            $table->enum('account_status', ['ACTIVE', 'SUSPENDED'])
                ->default('ACTIVE')
                ->after('role');
            $table->boolean('selling_enabled')->nullable()->after('account_status');
            $table->boolean('is_online')->nullable()->after('selling_enabled');
            $table->index(['role', 'account_status']);
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_selling_enabled_role_check CHECK ((role = 'FARMER' AND selling_enabled IS NOT NULL) OR (role <> 'FARMER' AND selling_enabled IS NULL))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_is_online_role_check CHECK ((role = 'DELIVERY_AGENT' AND is_online IS NOT NULL) OR (role <> 'DELIVERY_AGENT' AND is_online IS NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE users DROP CHECK users_selling_enabled_role_check');
        DB::statement('ALTER TABLE users DROP CHECK users_is_online_role_check');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role', 'account_status']);
            $table->dropColumn([
                'last_name',
                'phone',
                'address',
                'township',
                'role',
                'account_status',
                'selling_enabled',
                'is_online',
            ]);
            $table->renameColumn('first_name', 'name');
        });
    }
};
