<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Support\OrderProgress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillOrderStatusHistory extends Command
{
    protected $signature = 'orders:backfill-status-history';
    protected $description = 'Append only verifiable legacy order events; never infer missing transition times';

    public function handle(): int
    {
        $inserted = 0;
        Order::query()->select('id')->chunkById(100, function ($orders) use (&$inserted): void {
            foreach ($orders as $snapshot) {
                DB::transaction(function () use ($snapshot, &$inserted): void {
                    $order = Order::query()->whereKey($snapshot->id)->lockForUpdate()->firstOrFail();
                    foreach (OrderProgress::evidence($order) as $event) {
                        // Unknown previous states stay NULL; no inferred chain is written.
                        if ($order->statusHistories()->where('to_status', $event['to_status'])->where('created_at', $event['created_at'])->exists()) continue;
                        $order->statusHistories()->create(['from_status' => null, ...$event]);
                        $inserted++;
                    }
                });
            }
        });
        $this->info("Appended {$inserted} verifiable events. Current order statuses were preserved.");
        return self::SUCCESS;
    }
}
