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
        if ($request->query('role') === User::ROLE_FARMER && $request->boolean('role_view')) {
            return redirect()->route('admin.farmers.index', $request->only(['search', 'status', 'page']));
        }
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(User::MANAGEABLE_ROLES)],
            'role_view' => ['sometimes', 'boolean'],
            'status' => ['nullable', Rule::in([User::STATUS_ACTIVE, User::STATUS_SUSPENDED])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $users = User::query()
            ->whereIn('role', User::MANAGEABLE_ROLES)
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function ($userQuery) use ($term): void {
                    $userQuery->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('account_status', $status))
            ->orderBy('first_name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roleSpecificView' => $request->boolean('role_view') && isset($filters['role']),
        ]);
    }

    public function show(Request $request, User $user): View|RedirectResponse
    {
        abort_unless(in_array($user->role, User::MANAGEABLE_ROLES, true), 404);
        if ($user->role === User::ROLE_FARMER) return redirect()->route('admin.farmers.show', ['farmer' => $user]);
        $list = $request->only(['search', 'role', 'role_view', 'status', 'page']);
        if ($request->boolean('role_view')) {
            abort_unless($request->query('role') === $user->role, 404);
        }

        $listTitle = $request->boolean('role_view')
            ? str($user->role)->lower()->replace('_', ' ')->title()->plural()->toString()
            : 'All Accounts';

        return view('admin.users.show', compact('user', 'list', 'listTitle'));
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        abort_unless(in_array($user->role, User::MANAGEABLE_ROLES, true), 404);

        $validated = $request->validated();
        $user->account_status = $validated['status'];

        if ($user->role === User::ROLE_DELIVERY_AGENT && $validated['status'] === User::STATUS_SUSPENDED) {
            $user->is_online = false;
        }

        $user->save();

        $query = array_filter([
            'search' => $validated['search_filter'] ?? null,
            'role' => $validated['role_filter'] ?? null,
            'role_view' => $validated['role_view_filter'] ?? null,
            'status' => $validated['status_filter'] ?? null,
        ], static fn ($value): bool => $value !== null && $value !== '');

        $statusMessage = $validated['status'] === User::STATUS_SUSPENDED
            ? 'user-deactivated'
            : 'user-reactivated';

        return redirect()->route('admin.users.index', $query)->with('status', $statusMessage);
    }
}
