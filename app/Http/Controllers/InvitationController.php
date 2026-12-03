<?php

namespace App\Http\Controllers;

use App\Models\TeamInvitation;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function show(string $token, TenantContext $context): Response|RedirectResponse
    {
        $invitation = TeamInvitation::allTenants()
            ->where('token', $token)
            ->with('tenant')
            ->firstOrFail();

        if ($invitation->hasBeenAccepted()) {
            return redirect()->route('login')
                ->with('info', 'This invitation has already been accepted.');
        }

        if ($invitation->hasExpired()) {
            return redirect()->route('login')
                ->with('error', 'This invitation link has expired. Please ask an administrator for a new one.');
        }

        return Inertia::render('invitations/Accept', [
            'invitation' => [
                'email'       => $invitation->email,
                'role'        => $invitation->role,
                'tenant_name' => $invitation->tenant->name,
                'token'       => $token,
            ],
        ]);
    }

    public function accept(string $token, Request $request, TenantContext $context): RedirectResponse
    {
        $invitation = TeamInvitation::allTenants()
            ->where('token', $token)
            ->with('tenant')
            ->firstOrFail();

        if ($invitation->hasBeenAccepted()) {
            return redirect()->route('login')
                ->with('info', 'This invitation has already been accepted.');
        }

        if ($invitation->hasExpired()) {
            return redirect()->route('login')
                ->with('error', 'This invitation link has expired.');
        }

        $data = $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Set tenant context so the user is created under the right tenant.
        $context->set($invitation->tenant);

        $user = \App\Models\User::create([
            'tenant_id'         => $invitation->tenant_id,
            'name'              => $data['name'],
            'email'             => $invitation->email,
            'password'          => Hash::make($data['password']),
            'email_verified_at' => now(),
            'status'            => 'active',
        ]);
        $user->assignRole($invitation->role);

        $invitation->update(['accepted_at' => now()]);

        auth()->login($user);

        return redirect()->route('dashboard')
            ->with('success', "Welcome to {$invitation->tenant->name}! Your account has been created.");
    }
}
