<?php

namespace App\Http\Controllers\Billing;

use App\Contracts\PaymentGatewayInterface;
use App\Exceptions\InvalidWebhookSignatureException;
use App\Http\Controllers\Controller;
use App\Models\WebhookLog;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly SubscriptionService     $subscriptions,
    ) {}

    public function __invoke(Request $request): Response
    {
        $rawPayload = $request->getContent();
        $token      = $request->header('x-callback-token', '');

        try {
            $event = $this->gateway->constructWebhookEvent($rawPayload, $token);
        } catch (InvalidWebhookSignatureException $e) {
            Log::warning('[billing] invalid webhook token', ['error' => $e->getMessage()]);
            abort(403, $e->getMessage());
        }

        // For Xendit invoices the payload IS the invoice object (not nested).
        $raw            = json_decode($rawPayload, true) ?? [];
        $gatewayEventId = $raw['id'] ?? null;
        $rawTenantId    = $event->meta('tenant_id');
        $tenantId       = $rawTenantId ? (int) $rawTenantId : null;
        // Only keep tenant_id if the tenant actually exists (avoids FK violation on bad metadata).
        if ($tenantId && ! \App\Models\Tenant::where('id', $tenantId)->exists()) {
            $tenantId = null;
        }

        // Skip duplicate events (Xendit retries on non-200 responses).
        if ($gatewayEventId && WebhookLog::where('gateway', 'xendit')
                ->where('gateway_event_id', $gatewayEventId)
                ->where('status', 'processed')
                ->exists()) {
            return response('OK', 200);
        }

        // Create the log record before processing.
        $log = WebhookLog::create([
            'gateway'          => 'xendit',
            'gateway_event_id' => $gatewayEventId,
            'event_type'       => $event->type,
            'tenant_id'        => $tenantId,
            'status'           => 'received',
            'payload'          => $raw,
        ]);

        try {
            $this->subscriptions->handleWebhookEvent($event);
            $log->markProcessed();
        } catch (\Throwable $e) {
            // Log but return 200 to prevent Xendit from retrying indefinitely
            // for non-signature errors (e.g. duplicate events, missing data).
            Log::error('[billing] webhook handler error', [
                'type'  => $event->type,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $log->markFailed($e->getMessage());
        }

        return response('OK', 200);
    }
}
