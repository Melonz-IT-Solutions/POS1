<?php

namespace App\Contracts;

use App\DTOs\CheckoutResult;
use App\DTOs\WebhookEvent;
use App\Models\Plan;
use App\Models\Tenant;

interface PaymentGatewayInterface
{
    /**
     * Create a hosted checkout session for a plan subscription.
     *
     * @param  Tenant  $tenant     Tenant subscribing.
     * @param  Plan    $plan       Plan being purchased.
     * @param  string  $interval   'monthly' or 'yearly'.
     * @param  string  $successUrl URL to redirect after successful payment.
     * @param  string  $cancelUrl  URL to redirect if customer cancels.
     * @param  int|null $invoiceId Our internal invoice ID to embed in metadata.
     */
    public function createCheckoutSession(
        Tenant  $tenant,
        Plan    $plan,
        string  $interval,
        string  $successUrl,
        string  $cancelUrl,
        ?int    $invoiceId = null,
    ): CheckoutResult;

    /**
     * Verify and parse an inbound webhook request.
     *
     * @param  string $rawPayload  Raw request body bytes.
     * @param  string $signature   Value of the gateway's signature header.
     * @return WebhookEvent
     *
     * @throws \App\Exceptions\InvalidWebhookSignatureException
     */
    public function constructWebhookEvent(string $rawPayload, string $signature): WebhookEvent;
}
