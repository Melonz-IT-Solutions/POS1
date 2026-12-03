<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Issues gapless, tenant-scoped document numbers using SELECT … FOR UPDATE
 * row locking inside the caller's transaction.
 *
 * Usage — always call inside DB::transaction():
 *
 *   $svc = app(TenantSequenceService::class);
 *   $receiptNo = $svc->nextReceipt($tenantId, $prefix);
 *   $poNo      = $svc->nextPo($tenantId);
 */
class TenantSequenceService
{
    /**
     * Return the next sequence value for ($tenantId, $type, $date),
     * incrementing the counter atomically with FOR UPDATE.
     *
     * MUST be called inside an active DB transaction.
     */
    public function next(int $tenantId, string $type, string $date): int
    {
        // Ensure the row exists (INSERT IGNORE is atomic; duplicate is silently skipped).
        DB::table('tenant_sequences')->insertOrIgnore([
            'tenant_id'  => $tenantId,
            'type'       => $type,
            'date'       => $date,
            'next_val'   => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Lock the row for the duration of the outer transaction.
        $seq = DB::table('tenant_sequences')
            ->where('tenant_id', $tenantId)
            ->where('type', $type)
            ->where('date', $date)
            ->lockForUpdate()
            ->first();

        $val = (int) $seq->next_val;

        DB::table('tenant_sequences')
            ->where('id', $seq->id)
            ->update(['next_val' => $val + 1, 'updated_at' => now()]);

        return $val;
    }

    /**
     * Generate a receipt number.
     *
     * Format: {configPrefix}[-{suffix}]-{YYYYMMDD}-{00001}
     *   e.g. "OR-20261128-00001"  (regular sale)
     *        "OR-HOLD-20261128-00001" (held sale)
     *        "OR-RF-20261128-00001"   (refund)
     */
    public function nextReceipt(
        int    $tenantId,
        string $configPrefix,
        string $suffix = '',
    ): string {
        $type = 'receipt' . ($suffix ? '_' . strtolower($suffix) : '');
        $date = now()->format('Ymd');
        $seq  = $this->next($tenantId, $type, $date);

        $finalPrefix = $suffix
            ? "{$configPrefix}-{$suffix}"
            : $configPrefix;

        return sprintf('%s-%s-%05d', $finalPrefix, $date, $seq);
    }

    /**
     * Generate a purchase-order number.
     *
     * Format: PO-{YYYYMMDD}-{0001}
     */
    public function nextPo(int $tenantId): string
    {
        $date = now()->format('Ymd');
        $seq  = $this->next($tenantId, 'po', $date);

        return sprintf('PO-%s-%04d', $date, $seq);
    }
}
