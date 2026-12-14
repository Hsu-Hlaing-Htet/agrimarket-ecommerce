<?php

namespace App\Console\Commands;

use App\Models\DeliveryAssignment;
use App\Services\DeliveryAssignmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireDeliveryOffers extends Command
{
    protected $signature = 'deliveries:expire-offers';
    protected $description = 'Expire delivery offers that were not answered within five minutes';

    public function handle(DeliveryAssignmentService $service): int
    {
        DeliveryAssignment::query()->where('status','PENDING')->where('expires_at','<=',now())->orderBy('id')->chunkById(100, function ($offers) use ($service): void {
            foreach ($offers as $offer) {
                DB::transaction(function () use ($offer, $service): void {
                    $locked = DeliveryAssignment::query()->whereKey($offer->id)->lockForUpdate()->first();
                    if ($locked) $service->expire($locked);
                }, 3);
            }
        });

        return self::SUCCESS;
    }
}
