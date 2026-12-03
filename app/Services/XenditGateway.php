<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\DTOs\CheckoutResult;
use App\DTOs\WebhookEvent;
use App\Exceptions\InvalidWebhookSignatureException;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;

class XenditGateway implements PaymentGatewayInterface
{
    private string $secretKey;
    private string $webhookToken;
    private string $apiUrl;

    public function __construct()
    {
        $this->secretKey    = config('services.xendit.secret_key') ?? '';
        $this->webhookToken = config('services.xendit.webhook_token') ?? '';
        $this->apiUrl       = config('services.xendit.api_url') ?? 'https://api.xendit.co';
    }

    // ── PaymentGatewayInterface ───────────────────────────────────────────────

    public function createCheckoutSession(
        Tenant  $tenant,
        Plan    $plan,
        string  $interval,
        string  $successUrl,
        string  $cancelUrl,
        ?int    $invoiceId = null,
    ): CheckoutResult {
        $amountCents = $interval === 'yearly' ? $plan->price_yearly : $plan->price_monthly;

        // Xendit Invoice API expects amounts in pesos (PHP), not centavos.
        $amountPesos = $amountCents / 100;
        $description = "{$plan->name} Plan — " . ucfirst($interval);

        $payload = [
            'external_id'          => "pos1-{$tenant->id}-" . uniqid(),
            'amount'               => $amountPesos,
            'currency'             => 'PHP',
            'description'          => $description,
            'success_redirect_url' => $successUrl,
            'failure_redirect_url' => $cancelUrl,
            'payment_methods'      => ['CREDIT_CARD', 'GCASH', 'PAYMAYA', 'GRABPAY', 'BPI'],
            'metadata'             => [
                'tenant_id'  => (string) $tenant->id,
                'plan_id'    => (string) $plan->id,
                'plan_code'  => $plan->code,
                'interval'   => $interval,
                'invoice_id' => $invoiceId !== null ? (string) $invoiceId : null,
            ],
        ];

        $response = $this->http()
            ->post("{$this->apiUrl}/v2/invoices", $payload)
            ->throw();

        $data = $response->json();

        return new CheckoutResult(
            sessionId:   $data['id'],
            checkoutUrl: $data['invoice_url'],
        );
    }

    public function constructWebhookEvent(string $rawPayload, string $signature): WebhookEvent
    {
        $this->verifySignature($signature);

        $data   = json_decode($rawPayload, true);
        $status = strtoupper($data['status'] ?? '');

        // Map Xendit invoice statuses to our internal event types.
        $type = match ($status) {
            'PAID', 'SETTLED' => 'payment.paid',
            'EXPIRED'         => 'payment.failed',
            default           => 'invoice.' . strtolower($status),
        };

        // Xendit sends amounts in pesos; convert back to centavos for internal use.
        $amountPesos = (float) ($data['amount'] ?? 0);

        return new WebhookEvent(
            type:             $type,
            gatewayPaymentId: $data['id'] ?? '',
            gatewaySessionId: $data['id'] ?? '',
            amount:           (int) round($amountPesos * 100),
            currency:         $data['currency'] ?? 'PHP',
            paymentMethod:    $data['payment_channel'] ?? null,
            metadata:         $data['metadata'] ?? [],
        );
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withBasicAuth($this->secretKey, '')
            ->acceptJson()
            ->contentType('application/json');
    }

    /**
     * Verify Xendit webhook callback token.
     *
     * Xendit sends a static token in the x-callback-token header.
     * Configure it once in your Xendit dashboard and store it as XENDIT_WEBHOOK_TOKEN.
     */
    private function verifySignature(string $token): void
    {
        if (empty($this->webhookToken)) {
            // If no token configured (local dev), skip verification.
            return;
        }

        if (! hash_equals($this->webhookToken, $token)) {
            throw new InvalidWebhookSignatureException('Invalid webhook token.');
        }
    }
}
