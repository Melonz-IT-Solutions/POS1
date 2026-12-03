<?php

namespace App\Http\Middleware;

use App\Models\ImpersonationLog;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckImpersonationExpiry
{
    public function handle(Request $request, Closure $next): Response
    {
        $impersonating = $request->session()->get('impersonating');

        if (! $impersonating) {
            return $next($request);
        }

        $expiresAt = $impersonating['expires_at'] ?? 0;

        if (time() <= $expiresAt) {
            return $next($request);
        }

        // Session has expired — auto-terminate and restore the original super-admin.
        $originalId   = (int) ($impersonating['original_id'] ?? 0);
        $tenantName   = $impersonating['tenant_name'] ?? 'tenant';
        $logId        = $impersonating['impersonation_log_id'] ?? null;

        if ($logId) {
            ImpersonationLog::where('id', $logId)->whereNull('ended_at')->update(['ended_at' => now()]);
        }

        $request->session()->forget('impersonating');

        if ($originalId) {
            Auth::loginUsingId($originalId);
            $request->session()->migrate(true);
        }

        app(TenantContext::class)->clear();

        Log::info("[impersonation] auto-expired: super_admin={$originalId} left {$tenantName}");

        return redirect()->route('super-admin.dashboard')
            ->with('warning', "Your impersonation session for {$tenantName} expired after 60 minutes.");
    }
}
