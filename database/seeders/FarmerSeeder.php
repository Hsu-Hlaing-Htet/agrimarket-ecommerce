<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\FarmerProfile;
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
        DemoAccounts::withoutOutgoingMail(function (): void {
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
                            $existing = DemoAccounts::find(User::ROLE_FARMER, $number);
                            if ($existing) {
                                DemoAccounts::create(User::ROLE_FARMER, $number);
                                $this->refreshDemoProfile($existing, $number);
                                return;
                            }
                            $registeredAt = now()->subDays(100 + $number)->startOfDay()->addHours(9);
                            $farmer = DemoAccounts::create(User::ROLE_FARMER, $number, [
                                'account_status' => User::STATUS_ACTIVE,
                                'selling_enabled' => false,
                                'email_verified_at' => $number === 65 ? null : $registeredAt->copy()->addHour(),
                                'created_at' => $registeredAt,
                                'updated_at' => $registeredAt,
                            ]);
                            $farm = FarmerProfileFactory::new()->make(['user_id' => $farmer->id])->only(FarmerRegistration::FIELDS);
                            $revisionCount = $number <= 10 ? 2 : 1;
                            foreach (range(1, $revisionCount) as $revision) {
                                $submittedAt = $registeredAt->copy()->addDays(($revision - 1) * 8);
                                $submittedFarm = $farm;
                                if ($revision < $revisionCount) {
                                    $submittedFarm['farm_address'] = 'Near the main village road (plot address incomplete)';
                                    $submittedFarm['village_ward'] = null;
                                }
                                $submission = Carbon::withTestNow($submittedAt, function () use ($farmer, $submittedFarm, $revision) {
                                    $farm = $submittedFarm;
                                    return DemoKycDocument::withUpload($farmer, $revision, function ($document) use ($farmer, $farm) {
                                        $data = ['farm' => $farm, 'nrc_number' => $farmer->nrc, 'nrc_document' => $document];
                                        Validator::make($data, FarmerRegistration::rules($farm['state_region'], $farmer->id))->validate();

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
        });
    }

    private function refreshDemoProfile(User $farmer, int $number): void
    {
        $profile = FarmerProfile::where('user_id', $farmer->id)->first();
        if (! $profile) return;
        if ($profile->farm_name === 'Green Irrawaddy Farm'
            && str_starts_with((string) $profile->description, 'Family-run farm growing ')
            && ! str_contains((string) $profile->farm_address, '(synthetic demo)')) {
            DB::table('farmer_profiles')->where('id', $profile->id)->update(['farm_name' => 'Mya Ayeyar Farm']);
            return;
        }
        if (! str_ends_with((string) $profile->farm_address, ' (synthetic demo)')
            || $profile->description !== 'Synthetic demonstration farm growing seasonal crops for local markets.'
            || ! str_ends_with((string) $profile->farm_name, ' '.sprintf('%02d', $number))) return;
        $products = implode(' and ', array_map('strtolower', $profile->main_products ?? []));
        $name = substr($profile->farm_name, 0, -3);
        DB::table('farmer_profiles')->where('id', $profile->id)->update([
            'farm_name' => $name === 'Green Irrawaddy Farm' ? 'Mya Ayeyar Farm' : $name,
            'farm_address' => substr($profile->farm_address, 0, -strlen(' (synthetic demo)')),
            'description' => 'Family-run farm growing '.($products ?: 'seasonal crops').' for local markets.',
        ]);
    }

    private function seedAccountHistory(User $admin, User $farmer, int $number, Carbon $registeredAt): void
    {
        $actions = match (true) {
            $number === 49, $number === 50 => ['ban', 'unban'],
            $number >= 51 => ['ban'],
            default => [],
        };
        $reasons = [
            'ban' => 'Repeated inconsistencies in farm registration information after a prior warning.',
            'unban' => 'Account access restored after reviewing the appeal.',
        ];
        foreach ($actions as $index => $action) {
            Carbon::withTestNow($registeredAt->copy()->addDays(25 + $index * 7), function () use ($admin, $farmer, $action, $reasons): void {
                $farmer->refresh();
                app(FarmerReviewService::class)->accountAction($admin, $farmer, $action, $farmer->account_status, $reasons[$action]);
            });
        }
    }
}
