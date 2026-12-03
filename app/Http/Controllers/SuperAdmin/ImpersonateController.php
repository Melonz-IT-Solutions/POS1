<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ImpersonationLog;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImpersonateController extends Controller
{
    private const EXPIRY_MINUTES = 60;

    /**
     * Begin impersonating a tenant's owner user.
     *
     * Guards:
     *  - Caller must be a super-admin (enforced by route middleware).
     *  - Cannot nest impersonations.
     *  - Tenant must have an owner account.
     *  - Cannot impersonate another super-admin.
     *  - Reason required.
     */
    public function start(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($request->session()->has('impersonating')) {
            return back()->with('error', 'Already impersonating. Stop the current session first.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $owner = $tenant->owner;

        if (! $owner) {
            return back()->with('error', 'This tenant has no owner account to impersonate.');
        }

        if ($owner->is_super_admin) {
            return back()->with('error', 'Cannot impersonate another super-admin.');
        }

        $superAdmin = $request->user();
        $expiresAt  = now()->addMinutes(self::EXPIRY_MINUTES);

        // Record this impersonation session for audit & expiry tracking.
        $log = ImpersonationLog::create([
            'impersonator_id'      => $superAdmin->id,
            'tenant_id'            => $tenant->id,
            'impersonated_user_id' => $owner->id,
            'reason'               => $data['reason'],
            'started_at'           => now(),
            'ip_address'           => $request->ip(),
            'user_agent'           => $request->userAgent(),
        ]);

        // Persist impersonation metadata before switching the authenticated user.
        $request->session()->put('impersonating', [
            'original_id'          => $superAdmin->id,
            'original_name'        => $superAdmin->name,
            'tenant_id'            => $tenant->id,
            'tenant_name'          => $tenant->name,
            'impersonation_log_id' => $log->id,
            'expires_at'           => $expiresAt->timestamp,
        ]);

        // Audit the event in the target tenant's context.
        try {
            AuditLog::create([
                'tenant_id'      => $tenant->id,
                'user_id'        => $superAdmin->id,
                'action'         => 'impersonation.started',
                'auditable_type' => \App\Models\User::class,
                'auditable_id'   => $owner->id,
                'old_values'     => null,
                'new_values'     => ['impersonated_by' => $superAdmin->email, 'reason' => $data['reason']],
                'ip_address'     => $request->ip(),
                'user_agent'     => $request->userAgent(),
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[impersonation] audit log failed: ' . $e->getMessage());
        }

        // Switch authenticated user. Migrate session to prevent fixation.
        Auth::login($owner);
        $request->session()->migrate(true);

        // Set tenant context for the redirect target.
        app(TenantContext::class)->set($tenant);

        Log::info("[impersonation] started: super_admin={$superAdmin->id} → tenant={$tenant->id} owner={$owner->id} expires={$expiresAt->toDateTimeString()}");

        return redirect()->route('dashboard')
            ->with('info', "Impersonating {$tenant->name}. Session expires in " . self::EXPIRY_MINUTES . " minutes.");
    }

    /**
     * End the impersonation and restore the original super-admin session.
     */
    public function stop(Request $request): RedirectResponse
    {
        $impersonating = $request->session()->get('impersonating');

        if (! $impersonating) {
            return redirect()->route('dashboard');
        }

        $originalId   = (int) ($impersonating['original_id'] ?? 0);
        $tenantName   = $impersonating['tenant_name'] ?? 'tenant';
        $tenantId     = $impersonating['tenant_id'] ?? null;
        $logId        = $impersonating['impersonation_log_id'] ?? null;

        // Close the impersonation log entry.
        if ($logId) {
            ImpersonationLog::where('id', $logId)->whereNull('ended_at')->update(['ended_at' => now()]);
        }

        // Write a stop audit entry before losing the context.
        try {
            if ($tenantId) {
                AuditLog::create([
                    'tenant_id'      => $tenantId,
                    'user_id'        => $originalId,
                    'action'         => 'impersonation.stopped',
                    'auditable_type' => null,
                    'auditable_id'   => null,
                    'old_values'     => null,
                    'new_values'     => null,
                    'ip_address'     => $request->ip(),
                    'user_agent'     => $request->userAgent(),
                    'created_at'     => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[impersonation] audit log failed on stop: ' . $e->getMessage());
        }

        $request->session()->forget('impersonating');

        Auth::loginUsingId($originalId);
        $request->session()->migrate(true);

        app(TenantContext::class)->clear();

        Log::info("[impersonation] stopped: super_admin={$originalId} left {$tenantName}");

        return redirect()->route('super-admin.dashboard')
            ->with('success', "Stopped impersonating {$tenantName}.");
    }
}
