<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmer_profiles', function (Blueprint $table): void {
            $table->string('state_region', 100)->nullable()->change();
            $table->string('township', 100)->nullable()->change();
            $table->text('farm_address')->nullable()->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Existing farmer profiles may have null legacy location fields. Review the data before any rollback.');
    }
};
