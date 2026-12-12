<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->date('date_of_birth')->nullable()->after('phone');
            $table->text('nrc')->nullable()->after('date_of_birth');
            $table->char('nrc_fingerprint', 64)->nullable()->after('nrc');
            $table->unique('nrc_fingerprint', 'users_nrc_fingerprint_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_nrc_fingerprint_unique');
            $table->dropColumn(['date_of_birth', 'nrc', 'nrc_fingerprint']);
        });
    }
};
