<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $role = $request->route('management_role');
        abort_unless(in_array($role, [User::ROLE_CUSTOMER, User::ROLE_DELIVERY_AGENT], true), 404);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in([User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_BANNED])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $users = User::query()
            ->withExists(['deliveryAssignments as has_active_delivery' => fn ($query) => $query->where('status', 'ACCEPTED')])
            ->where('role', $role)
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function ($userQuery) use ($term): void {
                    $userQuery->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('account_status', $status))
            ->orderBy('first_name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roleSpecificRole' => $role,
            'managementRoute' => $role === User::ROLE_CUSTOMER ? 'admin.customers' : 'admin.delivery-agents',
        ]);
    }

    public function show(Request $request, User $user): View|RedirectResponse
    {
        abort_unless($user->role === $request->route('management_role'), 404);
        if ($user->role === User::ROLE_DELIVERY_AGENT) {
            $user->loadExists(['deliveryAssignments as has_active_delivery' => fn ($query) => $query->where('status', 'ACCEPTED')]);
        }
        $list = $request->only(['search', 'status', 'page']);
        $managementRoute = $user->role === User::ROLE_CUSTOMER ? 'admin.customers' : 'admin.delivery-agents';
        $listTitle = $user->role === User::ROLE_CUSTOMER ? 'Customers' : 'Delivery Agents';

        return view('admin.users.show', compact('user', 'list', 'listTitle', 'managementRoute'));
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->role === $request->route('management_role'), 404);

        $validated = $request->validated();
        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $validated, $request): void {
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($actor->isActive() && $actor->hasRole(User::ROLE_ADMIN), 403);
            $target = User::lockForUpdate()->findOrFail($user->id);
            $restricted = match ($target->role) {
                User::ROLE_CUSTOMER => User::STATUS_BANNED,
                User::ROLE_DELIVERY_AGENT => User::STATUS_SUSPENDED,
                default => abort(403),
            };
            if ($target->role === User::ROLE_DELIVERY_AGENT && $validated['status'] === User::STATUS_SUSPENDED
                && \Illuminate\Support\Facades\Schema::hasTable('delivery_assignments')
                && \App\Models\DeliveryAssignment::query()->where('agent_id', $target->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'This delivery agent has an active assignment and cannot be deactivated yet.']);
            }
            $expected = $validated['status'] === User::STATUS_ACTIVE ? $restricted : User::STATUS_ACTIVE;
            abort_unless($target->account_status === $expected && in_array($validated['status'], [User::STATUS_ACTIVE, $restricted], true), 409);
            $target->account_status = $validated['status'];
            if ($target->role === User::ROLE_DELIVERY_AGENT) {
                $target->is_online = false;
            }
            $target->revokeAccess();
            $target->save();
        });

        $query = array_filter([
            'search' => $validated['search_filter'] ?? null,
            'status' => $validated['status_filter'] ?? null,
        ], static fn ($value): bool => $value !== null && $value !== '');

        $statusMessage = $user->role === User::ROLE_CUSTOMER
            ? ($validated['status'] === User::STATUS_ACTIVE ? 'user-unbanned' : 'user-banned')
            : ($validated['status'] === User::STATUS_ACTIVE ? 'user-reactivated' : 'user-deactivated');

        return redirect()->route($user->role === User::ROLE_CUSTOMER ? 'admin.customers.index' : 'admin.delivery-agents.index', $query)->with('status', $statusMessage);
    }
}
