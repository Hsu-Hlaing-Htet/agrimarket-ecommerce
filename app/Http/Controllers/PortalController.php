<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Admin\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasRole(User::ROLE_ADMIN)) {
            return view('admin.dashboard', app(DashboardMetrics::class)->get(in_array($request->query('range'), ['7D', '30D', '90D', '12M'], true) ? $request->query('range') : '30D'));
        }

        if ($user->hasRole(User::ROLE_DELIVERY_AGENT)) {
            return redirect()->route('delivery-agent.assignments.index');
        }

        $portal = self::dataFor($user);

        if ($user->hasRole(User::ROLE_FARMER)) {
            $range = in_array($request->query('range'), ['7D','30D','90D','12M'], true) ? $request->query('range') : '30D';
            return view('portals.farmer', app(\App\Services\Farmer\DashboardMetrics::class)->get($user, $range) + compact('portal', 'user'));
        }

        return view($user->hasRole(User::ROLE_FARMER) ? 'portals.farmer' : 'portals.show', [
            'portal' => $portal,
            'user' => $user,
        ]);
    }

    public static function dataFor(User $user): array
    {
        return match ($user->role) {
            User::ROLE_CUSTOMER => [
                'key' => 'customer',
                'title' => 'Customer Portal',
                'greeting' => 'Your marketplace home',
                'description' => 'Browse crop listings and manage your marketplace activity as those features become available.',
                'items' => ['Marketplace', 'Product Details', 'Favourites', 'Shopping Cart', 'Checkout', 'My Orders', 'Order Details', 'Payment Information', 'Product Reviews', 'Notifications', 'My Profile'],
                'next' => 'Explore the marketplace',
                'next_url' => route('marketplace'),
                'mobile_first' => false,
            ],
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
            User::ROLE_ADMIN => [
                'key' => 'admin',
                'title' => 'Admin Portal',
                'greeting' => 'Administration workspace',
                'description' => 'Administrative operations will be added with their complete approved workflows.',
                'items' => ['Customer Management', 'Farmer Management', 'Farmer KYC Review', 'Delivery Agent Management', 'Category Management', 'Product Oversight', 'Order Management', 'Payment and Refund Information', 'Delivery Assignment Management', 'Failed Delivery Management', 'Delivery Status Monitoring', 'Delivery Fee Management', 'Review Moderation', 'Contact Messages', 'Reports and Analytics', 'Notifications', 'My Profile'],
                'next' => 'Review your account',
                'next_url' => route('account.show'),
                'mobile_first' => false,
            ],
            User::ROLE_DELIVERY_AGENT => [
                'key' => 'delivery-agent',
                'title' => 'Delivery Agent Portal',
                'greeting' => 'Your delivery workspace',
                'description' => 'Manage assigned deliveries and view delivery history.',
                'items' => ['Incoming Assignments', 'Active Delivery', 'Pickup Information', 'Delivery Information', 'Delivery History', 'Notifications', 'My Profile'],
                'next' => 'Review your account',
                'next_url' => route('account.show'),
                'mobile_first' => true,
            ],
        };
    }
}
