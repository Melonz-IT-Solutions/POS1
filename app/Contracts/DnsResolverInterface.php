<?php

namespace App\Contracts;

interface DnsResolverInterface
{
    /**
     * Returns all TXT records for the given hostname.
     * Each element is an array; the text value is in the 'txt' key.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTxtRecords(string $host): array;
}
