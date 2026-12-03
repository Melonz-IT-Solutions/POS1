<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\InviteUserMail;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class TeamInvitationController extends Controller
{
    public function index(TenantContext $context): Response
    {
        $this->authorize('manage settings');

        $invitations = TeamInvitation::with('invitedBy')
            ->latest()
            ->get();

        return Inertia::render('admin/Invitations', [
            'invitations' => $invitations,
            'roles'       => ['Administrator', 'Manager', 'Cashier'],
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorize('manage settings');

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role'  => ['required', 'in:Administrator,Manager,Cashier'],
        ]);

        $tenant = $context->current();

        // Reject if already a member of this tenant.
        if (User::where('email', $data['email'])->exists()) {
            return back()->with('error', 'A user with this email already exists in your account.');
        }

        // Upsert — if a pending invitation exists for this email, refresh it.
        $invitation = TeamInvitation::updateOrCreate(
            ['email' => $data['email']],
            [
                'role'              => $data['role'],
                'token'             => TeamInvitation::generateToken(),
                'invited_by_user_id'=> $request->user()->id,
                'accepted_at'       => null,
                'expires_at'        => now()->addDays(7),
            ],
        );

        Mail::to($invitation->email)
            ->queue(new InviteUserMail($invitation, $tenant, $request->user()));

        return back()->with('success', "Invitation sent to {$invitation->email}.");
    }

    public function resend(TeamInvitation $teamInvitation, Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorize('manage settings');

        $tenant = $context->current();

        // Refresh token & expiry on resend.
        $teamInvitation->update([
            'token'      => TeamInvitation::generateToken(),
            'expires_at' => now()->addDays(7),
        ]);

        Mail::to($teamInvitation->email)
            ->queue(new InviteUserMail($teamInvitation, $tenant, $request->user()));

        return back()->with('success', "Invitation resent to {$teamInvitation->email}.");
    }

    public function destroy(TeamInvitation $teamInvitation): RedirectResponse
    {
        $this->authorize('manage settings');

        $teamInvitation->delete();

        return back()->with('success', 'Invitation revoked.');
    }
}
