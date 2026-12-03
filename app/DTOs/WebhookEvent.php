<?php

namespace App\DTOs;

final class WebhookEvent
{
    public function __construct(
        /** e.g. 'payment.paid', 'payment.failed' */
        public readonly string $type,

        /** Gateway's payment identifier (e.g. Xendit inv_xxx). */
        public readonly string $gatewayPaymentId,

        /** Gateway's checkout session identifier (e.g. Xendit inv_xxx). */
        public readonly string $gatewaySessionId,

        /** Amount in centavos. */
        public readonly int $amount,

        /** ISO 4217 currency code. */
        public readonly string $currency,

        /** Payment method used (CREDIT_CARD|GCASH|PAYMAYA|GRABPAY|BPI|…). */
        public readonly ?string $paymentMethod,

        /** Key-value metadata passed when creating the checkout session. */
        public readonly array $metadata,
    ) {}

    public function meta(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }
}
