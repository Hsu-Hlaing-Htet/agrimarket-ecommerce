<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerLoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_login_opens_storefront_and_keeps_session_until_logout(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
        $this->get(route('home'))->assertOk();
        $this->assertAuthenticatedAs($customer);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('home'))->assertOk();
    }

    public function test_customer_intended_protected_destination_is_preserved(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $destination = route('account.edit');

        $this->get($destination)->assertRedirect(route('login'));
        $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect($destination);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_other_roles_keep_their_existing_destinations(): void
    {
        foreach ([
            User::ROLE_FARMER => 'portal.farmer',
            User::ROLE_ADMIN => 'portal.admin',
            User::ROLE_DELIVERY_AGENT => 'portal.delivery-agent',
        ] as $role => $destination) {
            $user = User::factory()->create(['role' => $role]);
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($destination));
            $this->post(route('logout'))->assertRedirect(route('home'));
        }
    }
}
