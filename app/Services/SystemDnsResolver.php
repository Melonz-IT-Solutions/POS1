<?php

namespace App\Services;

use App\Contracts\DnsResolverInterface;

class SystemDnsResolver implements DnsResolverInterface
{
    public function getTxtRecords(string $host): array
    {
        $records = @dns_get_record($host, DNS_TXT);
        return is_array($records) ? $records : [];
    }
}
