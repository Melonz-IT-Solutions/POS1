<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Base Domain
    |--------------------------------------------------------------------------
    | The root domain used to derive subdomain slugs. Tenants are accessed at
    | {slug}.{domain}. Custom domains are verified via tenant_domains.
    */
    'domain' => env('TENANT_DOMAIN', 'pos1.ph'),
];
