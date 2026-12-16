<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const PAIRS = [
        'users' => [['latitude', 'longitude']],
        'orders' => [['pickup_latitude', 'pickup_longitude'], ['delivery_latitude', 'delivery_longitude']],
        'delivery_assignments' => [['latest_latitude', 'latest_longitude']],
    ];

    public function up(): void
    {
        foreach (self::PAIRS as $name => $pairs) {
            Schema::table($name, function (Blueprint $table) use ($pairs): void {
                foreach ($pairs as [$latitude, $longitude]) {
                    $table->decimal($latitude, 9, 6)->nullable();
                    $table->decimal($longitude, 9, 6)->nullable();
                }
            });
        }
        Schema::table('delivery_assignments', function (Blueprint $table): void {
            $table->decimal('location_accuracy', 7, 2)->nullable();
            $table->timestamp('location_captured_at', 3)->nullable();
            $table->timestamp('location_received_at', 3)->nullable();
            $table->uuid('tracking_run_id')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Location snapshots must be preserved. Use a reviewed forward migration.');
    }
};
