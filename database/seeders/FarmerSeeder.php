<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\FarmerReviewService;
use App\Services\FarmerSubmissionService;
use App\Support\FarmerRegistration;
use Database\Factories\FarmerProfileFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class FarmerSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();
        DemoAccounts::password();
        $this->call(AdminSeeder::class);
        $admin = User::where('email', DemoAccounts::email(User::ROLE_ADMIN, 1))->firstOrFail();
        if (! $admin->isActive()) {
            throw new RuntimeException('The demo reviewer must be active. Existing accounts were not changed.');
        }

        // 60 approved + 10 earlier rejected revisions + 3 pending + 2 rejected = 75.
        // Each farmer and their entire history commit together. Existing rows are never reset.
        User::withoutEvents(function () use ($admin): void {
            foreach (range(1, 65) as $number) {
                $paths = [];
                try {
                    DB::transaction(function () use ($admin, $number, &$paths): void {
                        $email = DemoAccounts::email(User::ROLE_FARMER, $number);
                        $existing = User::where('email', $email)->first();
                        if ($existing) {
                            if ($existing->role !== User::ROLE_FARMER) {
                                throw new RuntimeException('A reserved Farmer demo email is in use by another role.');
                            }
                            DemoAccounts::create(User::ROLE_FARMER, $number);
                            return;
                        }
                        $registeredAt = now()->subDays(100 + $number)->startOfDay()->addHours(9);
                        $farmer = DemoAccounts::create(User::ROLE_FARMER, $number, [
                            'account_status' => User::STATUS_ACTIVE,
                            'email_verified_at' => $number === 65 ? null : $registeredAt->copy()->addHour(),
                            'created_at' => $registeredAt,
                            'updated_at' => $registeredAt,
                        ]);
                        $farm = FarmerProfileFactory::new()->make(['user_id' => $farmer->id])->only(FarmerRegistration::FIELDS);
                        $farm['farm_name'] .= ' '.sprintf('%02d', $number);
                        $revisionCount = $number <= 10 ? 2 : 1;
                        foreach (range(1, $revisionCount) as $revision) {
                            $submittedAt = $registeredAt->copy()->addDays(($revision - 1) * 8);
                            $submittedFarm = $farm;
                            if ($revision < $revisionCount) {
                                $submittedFarm['farm_address'] = 'Near the main village road (synthetic demo; plot address incomplete)';
                                $submittedFarm['village_ward'] = null;
                            }
                            $submission = Carbon::withTestNow($submittedAt, function () use ($farmer, $submittedFarm, $revision) {
                                $farm = $submittedFarm;
                                return DemoKycDocument::withUpload($farmer, $revision, function ($document) use ($farmer, $farm) {
                                    $data = ['farm' => $farm, 'nrc_number' => $farmer->nrc, 'nrc_document' => $document];
                                    Validator::make($data, FarmerRegistration::rules($farm['state_region']))->validate();

                                    return app(FarmerSubmissionService::class)->submit($farmer, $data);
                                });
                            });
                            $paths[] = $submission->document_path;
                            $decision = $revision < $revisionCount || $number >= 64 ? 'REJECTED' : ($number <= 60 ? 'APPROVED' : null);
                            if ($decision) {
                                $reason = $revision < $revisionCount
                                    ? 'Farm address is incomplete. Add the plot and village or ward, then resubmit both NRC sides.'
                                    : 'The back side of the NRC document is not legible. Submit a clearer front-and-back PDF.';
                                Carbon::withTestNow($submittedAt->copy()->addDays(2)->addHours(4), fn () =>
                                    app(FarmerReviewService::class)->review($admin, $farmer, $submission->id, $decision, $decision === 'REJECTED' ? $reason : null)
                                );
                            }
                        }
                        if ($number <= 60) {
                            $this->seedAccountHistory($admin, $farmer, $number, $registeredAt);
                        }
                    });
                } catch (Throwable $error) {
                    Storage::disk('local')->delete($paths);
                    throw $error;
                }
            }
        });
    }

    private function seedAccountHistory(User $admin, User $farmer, int $number, Carbon $registeredAt): void
    {
        $actions = match (true) {
            $number === 49 => ['suspend', 'reactivate'],
            $number === 50 => ['ban', 'unban', 'reactivate'],
            $number === 57 => ['ban', 'unban'],
            $number >= 58 => ['suspend', 'ban'],
            $number >= 51 => ['suspend'],
            default => [],
        };
        $reasons = [
            'suspend' => 'Temporary restriction while an inaccurate farm contact detail is reviewed (demo).',
            'ban' => 'Repeated false farm information after an earlier warning (demo).',
            'unban' => 'Appeal accepted; account remains suspended pending reactivation (demo).',
            'reactivate' => 'Corrected information reviewed; account restriction resolved (demo).',
        ];
        foreach ($actions as $index => $action) {
            Carbon::withTestNow($registeredAt->copy()->addDays(25 + $index * 7), function () use ($admin, $farmer, $action, $reasons): void {
                $farmer->refresh();
                app(FarmerReviewService::class)->accountAction($admin, $farmer, $action, $farmer->account_status, $reasons[$action]);
            });
        }
    }
}
