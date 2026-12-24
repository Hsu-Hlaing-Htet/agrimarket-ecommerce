<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DeliveryAgentSeeder extends Seeder
{
    // These agents stay free for manual assignment; the workflow seeder uses the other online agents.
    public const AVAILABLE_AGENT_NUMBERS = [1, 2, 4, 5, 7, 8];

    public function run(): void
    {
        DemoAccounts::withoutOutgoingMail(function (): void {
            User::withoutEvents(function (): void {
                foreach (range(1, 15) as $number) {
                    $available = in_array($number, self::AVAILABLE_AGENT_NUMBERS, true);
                    $agent = DemoAccounts::create(User::ROLE_DELIVERY_AGENT, $number, [
                        'account_status' => $number % 10 === 0 ? User::STATUS_SUSPENDED : User::STATUS_ACTIVE,
                        'is_online' => $available || $number % 3 === 0,
                        'email_verified_at' => $number % 11 === 0 ? null : now()->subDays(499 + $number),
                    ]);
                    if ($available && $agent->isActive() && ! $agent->is_online
                        && ! $agent->deliveryAssignments()->where(fn ($query) => $query
                            ->where('status', 'ACCEPTED')
                            ->orWhere(fn ($pending) => $pending->where('status', 'PENDING')->where('expires_at', '>', now())))->exists()) {
                        $agent->forceFill(['is_online' => true])->saveQuietly();
                    }
                }
            });
        });
    }
}
