<?php

namespace App\DTOs;

final class CheckoutResult
{
    public function __construct(
        /** The gateway's checkout session identifier (e.g. Xendit inv_xxx). */
        public readonly string $sessionId,

        /** The URL to redirect the customer to for payment. */
        public readonly string $checkoutUrl,
    ) {}
}
