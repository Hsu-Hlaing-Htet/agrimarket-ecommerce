<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Admin\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function customer(): RedirectResponse
    {
        return redirect()->route('home');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasRole(User::ROLE_ADMIN)) {
            $range = $request->validate(['range' => ['nullable', 'in:7D,30D,90D,12M']])['range'] ?? '30D';
            return view('admin.dashboard', app(DashboardMetrics::class)->get($range));
        }

        if ($user->hasRole(User::ROLE_DELIVERY_AGENT)) {
            return redirect()->route('delivery-agent.assignments.index');
        }

        if ($user->hasRole(User::ROLE_FARMER)) {
            $portal = self::dataFor($user);
            $range = $request->validate(['range' => ['nullable', 'in:7D,30D,90D,12M']])['range'] ?? '30D';
            return view('portals.farmer', app(\App\Services\Farmer\DashboardMetrics::class)->get($user, $range) + compact('portal', 'user'));
        }

        abort(403);
    }

    public static function dataFor(User $user): array
    {
        return match ($user->role) {
            User::ROLE_FARMER => [
                'key' => 'farmer',
                'title' => 'Farmer Portal',
                'greeting' => 'Your farm workspace',
                'description' => 'Manage your products, inventory, orders, and farm verification.',
                'items' => ['Products', 'Inventory', 'Orders', 'Sales Reports'],
                'next' => 'Review your account',
                'next_url' => route('account.show'),
                'mobile_first' => false,
            ],
            default => abort(403),
        };
    }
}
