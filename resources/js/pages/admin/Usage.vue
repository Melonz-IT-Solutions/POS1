<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { BarChart3, CheckCircle2, Package, Users, TrendingUp, Receipt } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import * as UsageController from '@/actions/App/Http/Controllers/Admin/UsageController';

interface UsageMetric {
    used: number;
    limit: number | null;
}

interface Props {
    products: UsageMetric;
    users: UsageMetric;
    transactions: UsageMetric;
    transactions_this_month: number;
    revenue_this_month: number;
    plan: { name: string; code: string } | null;
    plan_features: Record<string, string>;
}

const props = defineProps<Props>();

const page = usePage<{ usage_warnings: string[] }>();
const warnings = computed(() => page.props.usage_warnings ?? []);

function pct(metric: UsageMetric): number {
    if (metric.limit === null || metric.limit <= 0) return 0;
    return Math.min(100, Math.round((metric.used / metric.limit) * 100));
}

function barColor(metric: UsageMetric): string {
    const p = pct(metric);
    if (p >= 100) return 'bg-destructive';
    if (p >= 80)  return 'bg-amber-500';
    return 'bg-primary';
}

function formatCurrency(cents: number): string {
    return '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
}

const featureList = computed(() => Object.entries(props.plan_features));
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Plan & Usage', href: UsageController.index.url() }]">
        <div class="p-6 space-y-6 max-w-3xl">

            <!-- Header -->
            <div>
                <h1 class="text-2xl font-bold">Plan & Usage</h1>
                <p class="text-muted-foreground text-sm mt-1">
                    Current plan:
                    <span class="font-semibold text-foreground">{{ plan?.name ?? 'No Plan' }}</span>
                </p>
            </div>

            <!-- Limit warnings -->
            <div v-if="warnings.length" class="space-y-2">
                <div
                    v-for="(w, i) in warnings"
                    :key="i"
                    class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200"
                >
                    <TrendingUp class="h-4 w-4 mt-0.5 shrink-0" />
                    {{ w }}
                </div>
            </div>

            <!-- Usage meters -->
            <div class="rounded-xl border p-6 space-y-6">
                <h2 class="font-semibold text-base border-b pb-3">Resource Limits</h2>

                <!-- Products -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2 font-medium">
                            <Package class="h-4 w-4 text-muted-foreground" />
                            Products
                        </div>
                        <span class="text-muted-foreground">
                            <span class="font-semibold text-foreground">{{ products.used }}</span>
                            <template v-if="products.limit !== null"> / {{ products.limit }}</template>
                            <template v-else> (unlimited)</template>
                        </span>
                    </div>
                    <div v-if="products.limit !== null" class="h-2 w-full rounded-full bg-muted overflow-hidden">
                        <div
                            :class="['h-full rounded-full transition-all', barColor(products)]"
                            :style="{ width: pct(products) + '%' }"
                        />
                    </div>
                </div>

                <!-- Users -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2 font-medium">
                            <Users class="h-4 w-4 text-muted-foreground" />
                            Staff Accounts
                        </div>
                        <span class="text-muted-foreground">
                            <span class="font-semibold text-foreground">{{ users.used }}</span>
                            <template v-if="users.limit !== null"> / {{ users.limit }}</template>
                            <template v-else> (unlimited)</template>
                        </span>
                    </div>
                    <div v-if="users.limit !== null" class="h-2 w-full rounded-full bg-muted overflow-hidden">
                        <div
                            :class="['h-full rounded-full transition-all', barColor(users)]"
                            :style="{ width: pct(users) + '%' }"
                        />
                    </div>
                </div>

                <!-- Transactions (only shown when plan has a cap) -->
                <div v-if="transactions.limit !== null" class="space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <div class="flex items-center gap-2 font-medium">
                            <Receipt class="h-4 w-4 text-muted-foreground" />
                            Transactions this month
                        </div>
                        <span class="text-muted-foreground">
                            <span class="font-semibold text-foreground">{{ transactions.used }}</span>
                             / {{ transactions.limit }}
                        </span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-muted overflow-hidden">
                        <div
                            :class="['h-full rounded-full transition-all', barColor(transactions)]"
                            :style="{ width: pct(transactions) + '%' }"
                        />
                    </div>
                </div>
            </div>

            <!-- Monthly stats -->
            <div class="grid grid-cols-2 gap-4">
                <div class="rounded-xl border p-5 space-y-1">
                    <div class="flex items-center gap-2 text-muted-foreground text-xs uppercase tracking-wide font-semibold">
                        <Receipt class="h-4 w-4" />
                        Transactions this month
                    </div>
                    <p class="text-3xl font-bold">{{ transactions_this_month.toLocaleString() }}</p>
                </div>
                <div class="rounded-xl border p-5 space-y-1">
                    <div class="flex items-center gap-2 text-muted-foreground text-xs uppercase tracking-wide font-semibold">
                        <BarChart3 class="h-4 w-4" />
                        Revenue this month
                    </div>
                    <p class="text-3xl font-bold">{{ formatCurrency(revenue_this_month) }}</p>
                </div>
            </div>

            <!-- Feature flags -->
            <div v-if="featureList.length" class="rounded-xl border p-6 space-y-4">
                <h2 class="font-semibold text-base border-b pb-3">Included Features</h2>
                <ul class="grid grid-cols-2 gap-2">
                    <li
                        v-for="([key, name]) in featureList"
                        :key="key"
                        class="flex items-center gap-2 text-sm"
                    >
                        <CheckCircle2 class="h-4 w-4 text-green-600 shrink-0" />
                        {{ name }}
                    </li>
                </ul>
            </div>

            <p v-else class="text-sm text-muted-foreground">
                No plan assigned. Contact your administrator to subscribe.
            </p>

        </div>
    </AppLayout>
</template>
