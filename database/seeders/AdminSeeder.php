<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::withoutOutgoingMail(function (): void {
            User::withoutEvents(function (): void {
                $email = DemoAccounts::email(User::ROLE_ADMIN, 1);
                $admin = User::where('email', $email)->first() ?? DemoAccounts::find(User::ROLE_ADMIN, 1);

                if (! $admin) {
                    DemoAccounts::create(User::ROLE_ADMIN, 1);
                    return;
                }
                if ($admin->role !== User::ROLE_ADMIN) {
                    throw new RuntimeException('The primary admin email belongs to another role. No account was overwritten.');
                }

                $changes = [];
                if ($admin->email !== $email) $changes['email'] = $email;
                if ($admin->account_status !== User::STATUS_ACTIVE) $changes['account_status'] = User::STATUS_ACTIVE;
                if (! Hash::check('p@ssword', $admin->password)) $changes['password'] = DemoAccounts::password();
                if ($changes) {
                    DB::table('users')->where('id', $admin->id)->update($changes);
                }
            });
        });
    }
}
