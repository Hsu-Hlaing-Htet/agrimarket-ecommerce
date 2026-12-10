<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

abstract class DevelopmentAccountSeeder extends Seeder
{
    abstract protected function accountType(): string;

    abstract protected function role(): string;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo account seeders are restricted to the local environment.');
        }

        if (config('mail.default') !== 'log') {
            throw new RuntimeException('Local demo account seeding requires MAIL_MAILER=log.');
        }

        $values = config('agrimarket.demo_users.'.$this->accountType(), []);
        $firstName = trim((string) ($values['first_name'] ?? ''));
        $lastName = trim((string) ($values['last_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($values['email'] ?? '')));
        $phone = trim((string) ($values['phone'] ?? ''));
        $address = trim((string) ($values['address'] ?? ''));
        $township = trim((string) ($values['township'] ?? ''));
        $password = (string) ($values['password'] ?? '');
        $allowWeakPasswords = filter_var(config('agrimarket.demo_allow_weak_passwords'), FILTER_VALIDATE_BOOL);

        if ($firstName === '' || $lastName === '') {
            throw new RuntimeException('Configure the demo account name fields in the local environment.');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Configure a valid email for this local demo account.');
        }

        if (! preg_match('/^\+?[0-9][0-9\s().-]{6,30}$/', $phone)) {
            throw new RuntimeException('Configure a synthetic local development phone number for this demo account.');
        }

        $hasStrongPassword = mb_strlen($password) >= 12
            && preg_match('/[A-Za-z]/', $password)
            && preg_match('/[0-9]/', $password);

        if ($password === '' || (! $hasStrongPassword && ! $allowWeakPasswords)) {
            throw new RuntimeException('Configure a private password of at least 12 characters containing letters and numbers.');
        }

        $isMarketplaceUser = in_array($this->role(), [User::ROLE_CUSTOMER, User::ROLE_FARMER], true);

        if ($isMarketplaceUser && ($address === '' || $township === '')) {
            throw new RuntimeException('Configure a sample address and township for the Customer or Farmer demo account.');
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== $this->role()) {
                throw new RuntimeException('The demo email belongs to another role; no user data was changed.');
            }

            return;
        }

        $user = new User([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'address' => $isMarketplaceUser ? $address : null,
            'township' => $isMarketplaceUser ? $township : null,
        ]);
        $user->role = $this->role();
        $user->account_status = User::STATUS_ACTIVE;
        $user->selling_enabled = $this->role() === User::ROLE_FARMER ? false : null;
        $user->is_online = $this->role() === User::ROLE_DELIVERY_AGENT ? false : null;
        $user->email_verified_at = now();
        $user->password = $password;
        $user->save();
    }
}
