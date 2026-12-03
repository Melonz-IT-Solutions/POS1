<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { AlertTriangle, CreditCard } from '@lucide/vue';

const page = usePage<{
    tenant: { subscription_status: string | null } | null;
}>();

const status = computed(() => page.props.tenant?.subscription_status ?? null);

const isPastDue = computed(() => status.value === 'past_due');
</script>

<template>
    <div
        v-if="isPastDue"
        class="flex items-center justify-between gap-4 bg-destructive/10 border-b border-destructive/20 px-4 py-2.5 text-sm text-destructive"
    >
        <div class="flex items-center gap-2">
            <AlertTriangle class="h-4 w-4 shrink-0" />
            <span>
                Your payment is past due. Some features may be restricted.
                Update your payment method to restore full access.
            </span>
        </div>
        <Link
            href="/billing"
            class="shrink-0 inline-flex items-center gap-1.5 rounded-md border border-destructive/40 px-3 py-1 text-xs font-semibold hover:bg-destructive/10 transition-colors"
        >
            <CreditCard class="h-3 w-3" />
            Update billing
        </Link>
    </div>
</template>
