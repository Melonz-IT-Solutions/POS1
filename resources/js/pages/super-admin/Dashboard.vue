<script setup lang="ts">
import { computed } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import {
    AlertTriangle,
    ArrowUpRight,
    Building2,
    CheckCircle2,
    Clock,
    Globe,
    TrendingDown,
    TrendingUp,
    Webhook,
    XCircle,
    AlertOctagon,
} from '@lucide/vue'
import AppLayout from '@/layouts/PlatformLayout.vue'
import superAdmin from '@/routes/super-admin'

// ── Types ─────────────────────────────────────────────────────────────────────

interface Stats {
    total_tenants: number
    active_tenants: number
    mrr_cents: number
    arr_cents: number
    active_paying: number
    past_due_count: number
    trials_ending_7d: number
    churn_this_month: number
    signups_this_month: number
    subscription_statuses: Record<string, number>
}

interface NeedsAttentionItem {
    id: number
    tenant_name: string
    created_at: string
    [key: string]: unknown
}

interface NeedsAttention {
    failed_payments: (NeedsAttentionItem & { amount: number })[]
    trials_expiring_3d: (NeedsAttentionItem & { slug: string; trial_ends_at: string; hours_left: number })[]
    failed_webhooks: (NeedsAttentionItem & { event_type: string; error: string | null })[]
    unverified_domains: (NeedsAttentionItem & { domain: string })[]
    over_limit: (NeedsAttentionItem & { issue: string })[]
}

interface MonthPoint { month: string; total: number }
interface SignupPoint { month: string; signups: number; cancellations: number }

interface PlanCount {
    id: number
    code: string
    name: string
    tenant_count: number
    active_subscription_count: number
}

interface RecentTenant {
    id: number
    name: string
    slug: string
    status: string
    plan: { name: string; code: string } | null
    trial_ends_at: string | null
    created_at: string
}

interface ActivityItem {
    action: string
    tenant_name: string
    user_name: string
    created_at: string
}

const props = defineProps<{
    stats: Stats
    needs_attention: NeedsAttention
    mrr_history: MonthPoint[]
    signups_cancellations_history: SignupPoint[]
    tenants_by_plan: PlanCount[]
    recent_tenants: RecentTenant[]
    recent_activity: ActivityItem[]
}>()

// ── Helpers ───────────────────────────────────────────────────────────────────

function peso(cents: number) {
    return '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 0 })
}

function shortMonth(ym: string) {
    const [y, m] = ym.split('-')
    return new Date(Number(y), Number(m) - 1).toLocaleDateString('en-PH', { month: 'short' })
}

function timeAgo(d: string) {
    const diff = Date.now() - new Date(d).getTime()
    const mins  = Math.floor(diff / 60_000)
    if (mins < 1)  return 'just now'
    if (mins < 60) return `${mins}m ago`
    const hrs = Math.floor(mins / 60)
    if (hrs < 24)  return `${hrs}h ago`
    return `${Math.floor(hrs / 24)}d ago`
}

function formatDate(d: string) {
    return new Date(d).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })
}

// ── Computed helpers ──────────────────────────────────────────────────────────

const totalAttentionItems = computed(() =>
    props.needs_attention.failed_payments.length +
    props.needs_attention.trials_expiring_3d.length +
    props.needs_attention.failed_webhooks.length +
    props.needs_attention.unverified_domains.length +
    props.needs_attention.over_limit.length
)

const statusColors: Record<string, string> = {
    active:    'bg-green-100 text-green-700',
    suspended: 'bg-red-100 text-red-700',
    inactive:  'bg-gray-100 text-gray-500',
}

// ── MRR Chart ─────────────────────────────────────────────────────────────────

const mrrHasData = computed(() => props.mrr_history.some(d => d.total > 0))

const mrrPolyline = computed(() => {
    const values = props.mrr_history.map(d => d.total)
    const max    = Math.max(...values, 1)
    const W = 300, H = 50, n = values.length
    return values.map((v, i) => {
        const x = n === 1 ? W / 2 : (i / (n - 1)) * W
        const y = H - (v / max) * H
        return `${x.toFixed(1)},${y.toFixed(1)}`
    }).join(' ')
})

const mrrAreaPath = computed(() => {
    const values = props.mrr_history.map(d => d.total)
    const max    = Math.max(...values, 1)
    const W = 300, H = 50, n = values.length
    const pts = values.map((v, i) => {
        const x = n === 1 ? W / 2 : (i / (n - 1)) * W
        const y = H - (v / max) * H
        return `${x.toFixed(1)},${y.toFixed(1)}`
    })
    return `M 0,${H} L ${pts.join(' L ')} L ${W},${H} Z`
})

// ── Signups chart ─────────────────────────────────────────────────────────────

const signupsChartData = computed(() => props.signups_cancellations_history.slice(-6))

const signupsHasData = computed(() =>
    signupsChartData.value.some(d => d.signups > 0 || d.cancellations > 0)
)

const signupsMax = computed(() => {
    const all = signupsChartData.value.flatMap(d => [d.signups, d.cancellations])
    return Math.max(...all, 1)
})

function barWidth(val: number): string {
    return `${Math.round((val / signupsMax.value) * 100)}%`
}

// ── Action label prettifier ───────────────────────────────────────────────────

function prettyAction(action: string) {
    return action
        .replace(/\./g, ' › ')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, c => c.toUpperCase())
}

// ── Clickable KPI helper ──────────────────────────────────────────────────────

function goToTenants(params: Record<string, string> = {}) {
    router.get(superAdmin.tenants.index.url(), params)
}
</script>

<template>
    <AppLayout>
        <Head title="POS1 Platform — Dashboard" />

        <div class="max-w-7xl px-4 py-8 space-y-8">

            <!-- ── Header ──────────────────────────────────────────────────── -->
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">Platform Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-500">Real-time overview of all tenants, billing, and health.</p>
                </div>
                <span class="shrink-0 rounded-md border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs text-gray-500">
                    {{ new Date().toLocaleDateString('en-PH', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', timeZone: 'Asia/Manila' }) }}
                </span>
            </div>

            <!-- ── 6 KPI cards ─────────────────────────────────────────────── -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">

                <!-- MRR -->
                <div
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm cursor-pointer hover:border-gray-300 transition-colors"
                    @click="goToTenants()"
                    title="View all tenants"
                >
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">MRR</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 leading-none">{{ peso(stats.mrr_cents) }}</p>
                    <p class="mt-1 text-xs text-gray-400">
                        {{ stats.active_paying > 0 ? `from ${stats.active_paying} paying store${stats.active_paying !== 1 ? 's' : ''}` : 'no paid subscriptions yet' }}
                    </p>
                </div>

                <!-- Active paying -->
                <div
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm cursor-pointer hover:border-gray-300 transition-colors"
                    @click="goToTenants({ status: 'active' })"
                    title="View active tenants"
                >
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Paying</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 leading-none">{{ stats.active_paying }}</p>
                    <p class="mt-1 text-xs text-gray-400">active subscriptions</p>
                </div>

                <!-- Trials ending 7d -->
                <div
                    class="rounded-xl border p-4 shadow-sm cursor-pointer hover:border-amber-400 transition-colors"
                    :class="stats.trials_ending_7d > 0 ? 'border-amber-300 bg-amber-50' : 'border-gray-200 bg-white'"
                    @click="goToTenants()"
                    title="View tenants"
                >
                    <p class="text-xs font-medium uppercase tracking-wide"
                       :class="stats.trials_ending_7d > 0 ? 'text-amber-600' : 'text-gray-500'">Trials ending</p>
                    <p class="mt-1 text-2xl font-bold leading-none"
                       :class="stats.trials_ending_7d > 0 ? 'text-amber-700' : 'text-gray-900'">
                        {{ stats.trials_ending_7d }}
                    </p>
                    <p class="mt-1 text-xs" :class="stats.trials_ending_7d > 0 ? 'text-amber-500' : 'text-gray-400'">
                        within 7 days
                    </p>
                </div>

                <!-- Past due -->
                <div
                    class="rounded-xl border p-4 shadow-sm cursor-pointer hover:border-red-400 transition-colors"
                    :class="stats.past_due_count > 0 ? 'border-red-300 bg-red-50' : 'border-gray-200 bg-white'"
                    @click="goToTenants()"
                    title="View tenants"
                >
                    <p class="text-xs font-medium uppercase tracking-wide"
                       :class="stats.past_due_count > 0 ? 'text-red-600' : 'text-gray-500'">Past Due</p>
                    <p class="mt-1 text-2xl font-bold leading-none"
                       :class="stats.past_due_count > 0 ? 'text-red-700' : 'text-gray-900'">
                        {{ stats.past_due_count }}
                    </p>
                    <p class="mt-1 text-xs" :class="stats.past_due_count > 0 ? 'text-red-400' : 'text-gray-400'">
                        subscriptions
                    </p>
                </div>

                <!-- Churn this month -->
                <div
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm cursor-pointer hover:border-gray-300 transition-colors"
                    @click="goToTenants()"
                >
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">Churn</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 leading-none">{{ stats.churn_this_month }}</p>
                    <p class="mt-1 text-xs text-gray-400">canceled this month</p>
                </div>

                <!-- New stores — no green highlight (not actionable) -->
                <div
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm cursor-pointer hover:border-gray-300 transition-colors"
                    @click="goToTenants()"
                >
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">New Stores</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 leading-none">{{ stats.signups_this_month }}</p>
                    <p class="mt-1 text-xs text-gray-400">signed up this month</p>
                </div>
            </div>

            <!-- ── Needs Attention ─────────────────────────────────────────── -->
            <div v-if="totalAttentionItems > 0" class="rounded-xl border border-orange-200 bg-orange-50 overflow-hidden">
                <div class="border-b border-orange-200 px-5 py-3 flex items-center gap-2">
                    <AlertTriangle class="h-4 w-4 text-orange-500" />
                    <h2 class="font-medium text-orange-900">Needs Attention</h2>
                    <span class="ml-auto rounded-full bg-orange-200 px-2 py-0.5 text-xs font-bold text-orange-800">
                        {{ totalAttentionItems }}
                    </span>
                </div>
                <div class="divide-y divide-orange-100">

                    <!-- Failed payments -->
                    <template v-if="needs_attention.failed_payments.length">
                        <div class="px-5 py-3">
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-orange-700 uppercase tracking-wide">
                                <XCircle class="h-3.5 w-3.5" /> Failed Payments
                            </p>
                            <div class="space-y-1.5">
                                <div
                                    v-for="p in needs_attention.failed_payments" :key="p.id"
                                    class="flex items-center justify-between text-sm"
                                >
                                    <Link :href="superAdmin.tenants.index.url()" class="font-medium text-gray-800 hover:underline">
                                        {{ p.tenant_name }}
                                    </Link>
                                    <span class="flex items-center gap-3 text-gray-500">
                                        <span class="font-medium text-red-600">{{ peso(p.amount) }}</span>
                                        <span class="text-xs text-gray-400">{{ timeAgo(p.created_at) }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Trials expiring ≤3d -->
                    <template v-if="needs_attention.trials_expiring_3d.length">
                        <div class="px-5 py-3">
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-orange-700 uppercase tracking-wide">
                                <Clock class="h-3.5 w-3.5" /> Trials Expiring ≤ 3 days
                            </p>
                            <div class="space-y-1.5">
                                <div
                                    v-for="t in needs_attention.trials_expiring_3d" :key="t.id"
                                    class="flex items-center justify-between text-sm"
                                >
                                    <Link :href="superAdmin.tenants.show.url(t.id)" class="font-medium text-gray-800 hover:underline">
                                        {{ t.tenant_name }}
                                    </Link>
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                        {{ t.hours_left }}h left
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Failed webhooks -->
                    <template v-if="needs_attention.failed_webhooks.length">
                        <div class="px-5 py-3">
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-orange-700 uppercase tracking-wide">
                                <Webhook class="h-3.5 w-3.5" /> Failed Webhooks
                            </p>
                            <div class="space-y-1.5">
                                <div
                                    v-for="w in needs_attention.failed_webhooks" :key="w.id"
                                    class="flex items-start justify-between gap-4 text-sm"
                                >
                                    <div class="min-w-0">
                                        <span class="font-medium text-gray-800">{{ w.tenant_name }}</span>
                                        <span class="mx-1 text-gray-300">·</span>
                                        <span class="font-mono text-xs text-gray-500">{{ w.event_type }}</span>
                                    </div>
                                    <span class="shrink-0 text-xs text-gray-400">{{ timeAgo(w.created_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Unverified custom domains -->
                    <template v-if="needs_attention.unverified_domains.length">
                        <div class="px-5 py-3">
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-orange-700 uppercase tracking-wide">
                                <Globe class="h-3.5 w-3.5" /> Unverified Custom Domains
                            </p>
                            <div class="space-y-1.5">
                                <div
                                    v-for="d in needs_attention.unverified_domains" :key="d.id"
                                    class="flex items-center justify-between text-sm"
                                >
                                    <div>
                                        <span class="font-medium text-gray-800">{{ d.tenant_name }}</span>
                                        <span class="mx-1 text-gray-300">·</span>
                                        <span class="font-mono text-xs text-indigo-600">{{ d.domain }}</span>
                                    </div>
                                    <span class="text-xs text-gray-400">{{ timeAgo(d.created_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Over plan limit -->
                    <template v-if="needs_attention.over_limit.length">
                        <div class="px-5 py-3">
                            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold text-orange-700 uppercase tracking-wide">
                                <AlertOctagon class="h-3.5 w-3.5" /> Over Plan Limit
                            </p>
                            <div class="space-y-1.5">
                                <div
                                    v-for="o in needs_attention.over_limit" :key="o.id"
                                    class="flex items-center justify-between text-sm"
                                >
                                    <Link :href="superAdmin.tenants.show.url(o.id)" class="font-medium text-gray-800 hover:underline">
                                        {{ o.tenant_name }}
                                    </Link>
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
                                        {{ o.issue }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- ── Charts row ──────────────────────────────────────────────── -->
            <div class="grid gap-6 lg:grid-cols-2">

                <!-- MRR History -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-3 flex items-center justify-between">
                        <h2 class="font-medium text-gray-800">MRR — 12-month trend</h2>
                        <span class="text-xs text-gray-500">{{ peso(stats.mrr_cents) }} this month</span>
                    </div>
                    <div v-if="mrrHasData" class="px-5 pt-4 pb-2">
                        <svg viewBox="0 0 300 60" class="w-full h-16 overflow-visible" preserveAspectRatio="none">
                            <defs>
                                <linearGradient id="mrrGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%"   stop-color="#6366f1" stop-opacity="0.25" />
                                    <stop offset="100%" stop-color="#6366f1" stop-opacity="0" />
                                </linearGradient>
                            </defs>
                            <path :d="mrrAreaPath" fill="url(#mrrGrad)" />
                            <polyline
                                :points="mrrPolyline"
                                fill="none"
                                stroke="#6366f1"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                    <div v-else class="px-5 py-8 flex flex-col items-center text-center text-sm text-gray-400 gap-1">
                        <TrendingUp class="h-8 w-8 text-gray-200 mb-1" />
                        <p class="font-medium text-gray-500">No paid subscriptions yet</p>
                        <p>MRR will appear here once your first paying customer subscribes.</p>
                    </div>
                    <!-- Month labels (only show when there's data) -->
                    <div v-if="mrrHasData" class="flex justify-between px-5 pb-3 text-[10px] text-gray-400">
                        <span v-for="p in mrr_history" :key="p.month">{{ shortMonth(p.month) }}</span>
                    </div>
                </div>

                <!-- Signups vs Cancellations -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-3">
                        <h2 class="font-medium text-gray-800">Signups vs Cancellations</h2>
                        <p class="text-xs text-gray-400">Last 6 months</p>
                    </div>
                    <div v-if="signupsHasData" class="px-5 py-4 space-y-3">
                        <div v-for="row in signupsChartData" :key="row.month" class="space-y-1">
                            <div class="flex items-center justify-between text-xs text-gray-500">
                                <span class="w-10 font-medium">{{ shortMonth(row.month) }}</span>
                                <span class="flex gap-3 text-gray-400">
                                    <span class="text-green-600 font-medium">+{{ row.signups }}</span>
                                    <span class="text-red-500 font-medium">{{ row.cancellations > 0 ? `-${row.cancellations}` : '—' }}</span>
                                </span>
                            </div>
                            <div class="flex gap-1 h-2">
                                <div
                                    class="h-full rounded-full bg-green-400 transition-all"
                                    :style="{ width: barWidth(row.signups) }"
                                />
                                <div
                                    class="h-full rounded-full bg-red-300 transition-all"
                                    :style="{ width: barWidth(row.cancellations) }"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-else class="px-5 py-8 flex flex-col items-center text-center text-sm text-gray-400 gap-1">
                        <Building2 class="h-8 w-8 text-gray-200 mb-1" />
                        <p class="font-medium text-gray-500">No signups in the last 6 months</p>
                        <p>New store registrations will appear here.</p>
                    </div>
                    <div v-if="signupsHasData" class="border-t border-gray-100 px-5 py-2 flex gap-4 text-xs text-gray-500">
                        <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-3 rounded-full bg-green-400" /> Signups</span>
                        <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-3 rounded-full bg-red-300" /> Cancellations</span>
                    </div>
                </div>
            </div>

            <!-- ── Data grid ───────────────────────────────────────────────── -->
            <div class="grid gap-6 lg:grid-cols-2">

                <!-- Tenants by plan -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-3 flex items-center justify-between">
                        <h2 class="font-medium text-gray-800">Tenants by plan</h2>
                        <span class="text-xs text-gray-500">{{ stats.total_tenants }} total</span>
                    </div>
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Plan</th>
                                <th class="px-4 py-2.5 text-right font-medium text-gray-500">Tenants</th>
                                <th class="px-4 py-2.5 text-right font-medium text-gray-500">Active sub</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="p in tenants_by_plan" :key="p.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span :class="[
                                            'h-2 w-2 rounded-full',
                                            p.code === 'free'    ? 'bg-gray-400' :
                                            p.code === 'pro'     ? 'bg-indigo-400' :
                                            'bg-purple-500'
                                        ]" />
                                        <span class="font-medium text-gray-800">{{ p.name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right text-gray-600">{{ p.tenant_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <span :class="[
                                        'rounded-full px-2 py-0.5 text-xs font-medium',
                                        p.active_subscription_count > 0 ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500'
                                    ]">
                                        {{ p.active_subscription_count }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Recent signups -->
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-3 flex items-center justify-between">
                        <h2 class="font-medium text-gray-800">Recent signups</h2>
                        <Link
                            :href="superAdmin.tenants.index.url()"
                            class="flex items-center gap-1 text-xs text-indigo-600 hover:underline"
                        >
                            View all <ArrowUpRight class="h-3 w-3" />
                        </Link>
                    </div>
                    <div class="divide-y divide-gray-50">
                        <Link
                            v-for="t in recent_tenants"
                            :key="t.id"
                            :href="superAdmin.tenants.show.url(t.id)"
                            class="flex items-center justify-between px-4 py-3 hover:bg-gray-50 transition-colors"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ t.name }}</p>
                                <p class="text-xs text-gray-400">
                                    {{ t.slug }}.pos1.ph
                                    <span class="mx-1">·</span>
                                    {{ formatDate(t.created_at) }}
                                    <template v-if="t.trial_ends_at && new Date(t.trial_ends_at) > new Date()">
                                        <span class="mx-1">·</span>
                                        <span class="text-amber-500">trial</span>
                                    </template>
                                </p>
                            </div>
                            <div class="ml-4 flex items-center gap-2 shrink-0">
                                <span :class="[
                                    'hidden sm:inline rounded-full px-2 py-0.5 text-xs font-medium',
                                    t.plan?.code === 'free'    ? 'bg-gray-100 text-gray-600' :
                                    t.plan?.code === 'pro'     ? 'bg-indigo-100 text-indigo-700' :
                                    t.plan?.code === 'pro_max' ? 'bg-purple-100 text-purple-700' :
                                                                  'bg-gray-100 text-gray-500'
                                ]">{{ t.plan?.name ?? 'Free' }}</span>
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusColors[t.status] ?? 'bg-gray-100 text-gray-500']">
                                    {{ t.status }}
                                </span>
                                <TrendingUp v-if="t.status === 'active'" class="h-3.5 w-3.5 text-green-500" />
                                <TrendingDown v-else-if="t.status === 'suspended'" class="h-3.5 w-3.5 text-red-500" />
                                <Building2 v-else class="h-3.5 w-3.5 text-gray-400" />
                            </div>
                        </Link>
                        <div v-if="recent_tenants.length === 0" class="px-4 py-6 text-center text-sm text-gray-400">
                            No tenants yet.
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Activity feed ───────────────────────────────────────────── -->
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-gray-100 px-5 py-3">
                    <h2 class="font-medium text-gray-800">Recent Activity</h2>
                    <p class="text-xs text-gray-400">Across all stores</p>
                </div>
                <div class="divide-y divide-gray-50 max-h-80 overflow-y-auto">
                    <div
                        v-if="recent_activity.length === 0"
                        class="px-4 py-8 text-center text-sm text-gray-400"
                    >
                        No activity recorded yet. Activity is logged when stores sign up, make sales, and perform admin actions.
                    </div>
                    <div
                        v-for="(item, i) in recent_activity"
                        :key="i"
                        class="flex items-start gap-3 px-4 py-2.5"
                    >
                        <div class="mt-0.5 h-6 w-6 shrink-0 rounded-full bg-indigo-100 flex items-center justify-center">
                            <span class="text-[10px] font-bold text-indigo-600">{{ item.user_name.charAt(0).toUpperCase() }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-gray-800 leading-snug">
                                <span class="font-medium">{{ item.user_name }}</span>
                                <span class="mx-1 text-gray-400">·</span>
                                <span class="text-gray-600">{{ prettyAction(item.action) }}</span>
                            </p>
                            <p class="text-xs text-gray-400">
                                {{ item.tenant_name }}
                                <span class="mx-1">·</span>
                                {{ timeAgo(item.created_at) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
