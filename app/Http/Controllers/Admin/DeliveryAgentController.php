<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDeliveryAgentRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class DeliveryAgentController extends Controller
{
    public function store(SaveDeliveryAgentRequest $request): RedirectResponse
    {
        $agent = new User($request->validated());
        $agent->role = User::ROLE_DELIVERY_AGENT;
        $agent->account_status = User::STATUS_ACTIVE;
        $agent->selling_enabled = null;
        $agent->is_online = false;
        $agent->email_verified_at = null;
        $agent->save();
        $agent->sendEmailVerificationNotification();

        return redirect()
            ->route('admin.users.index', ['role' => User::ROLE_DELIVERY_AGENT])
            ->with('status', 'delivery-agent-created');
    }

    public function update(SaveDeliveryAgentRequest $request, User $deliveryAgent): RedirectResponse
    {
        abort_unless($deliveryAgent->role === User::ROLE_DELIVERY_AGENT, 404);

        $data = $request->validated();
        $password = $data['password'] ?? null;
        unset($data['password']);

        $emailChanged = $deliveryAgent->email !== $data['email'];
        $deliveryAgent->fill($data);

        if (is_string($password) && $password !== '') {
            $deliveryAgent->password = $password;
        }

        if ($emailChanged) {
            $deliveryAgent->email_verified_at = null;
        }

        $deliveryAgent->save();

        if ($emailChanged) {
            $deliveryAgent->sendEmailVerificationNotification();
        }

        return redirect()
            ->route('admin.users.index', ['role' => User::ROLE_DELIVERY_AGENT])
            ->with('status', $emailChanged ? 'delivery-agent-email-updated' : 'delivery-agent-updated');
    }
}
