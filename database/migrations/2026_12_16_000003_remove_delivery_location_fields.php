<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'users' => ['latitude', 'longitude'],
        'orders' => ['pickup_latitude', 'pickup_longitude', 'delivery_latitude', 'delivery_longitude'],
        'delivery_assignments' => [
            'latest_latitude', 'latest_longitude', 'location_accuracy',
            'location_captured_at', 'location_received_at', 'tracking_run_id',
        ],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $existing = array_values(array_intersect($columns, Schema::getColumnListing($table)));

            if ($existing !== []) {
                Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->dropColumn($existing));
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Removed coordinate values cannot be restored by a rollback.');
    }
};
