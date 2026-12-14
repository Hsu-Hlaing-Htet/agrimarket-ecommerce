<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('users')->whereIn('role', ['CUSTOMER', 'FARMER'])
                ->where('account_status', 'SUSPENDED')
                ->update(['account_status' => 'BANNED']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Original bans cannot safely be distinguished from legacy suspensions.');
    }
};
