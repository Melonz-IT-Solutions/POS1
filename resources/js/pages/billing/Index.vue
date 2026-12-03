<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, ref } from 'vue'
import { Check, Zap, Crown, Shield } from '@lucide/vue'
import billing from '@/routes/billing'

interface Feature { id: number; key: string; name: string }
interface Plan {
    id: number; code: string; name: string
    price_monthly: number; price_yearly: number
    max_products: number | null; max_users: number | null
    features: Feature[]
}
interface Subscription {
    id: number; status: string; interval: string
    current_period_start: string | null
    current_period_end: string | null
    cancel_at_period_end: boolean
    plan: Plan
}
interface Invoice {
    id: number; number: string; status: string
    amount_due: number; amount_paid: number
    interval: string; paid_at: string | null; created_at: string
}
interface TenantProps {
    id: number; name: string; slug: string; status: string
    plan: Plan | null; on_trial: boolean; trial_days_left: number
    subscription_status: string | null
}

const props = defineProps<{
    tenant: TenantProps
    subscription: Subscription | null
    invoices: Invoice[]
    plans: Plan[]
}>()

const interval = ref<'monthly' | 'yearly'>('monthly')
const checkoutLoading = ref(false)

async function checkout(plan: Plan) {
    checkoutLoading.value = true
    try {
        const { data } = await axios.post(billing.checkout.url(), {
            plan_id: plan.id,
            interval: interval.value,
        })
        // Full-page navigation — browser follows the redirect natively, no CORS issue.
        window.location.href = data.url
    } catch {
        checkoutLoading.value = false
    }
}

function cancelSubscription(immediately: boolean) {
    if (!confirm(immediately
        ? 'Cancel subscription immediately? You will lose access to paid features right now.'
        : 'Cancel at end of billing period? You will keep access until the period ends.'))
        return
    router.post(billing.cancelSubscription.url(), { immediately })
}

function peso(cents: number) {
    return '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 0 })
}

function formatDate(d: string | null) {
    if (!d) return '—'
    return new Date(d).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })
}

const currentPlanCode = computed(() => props.tenant.plan?.code ?? 'free')

const statusClasses: Record<string, string> = {
    active:   'bg-green-100 text-green-700',
    past_due: 'bg-red-100 text-red-700',
    canceled: 'bg-gray-100 text-gray-600',
    expired:  'bg-red-100 text-red-700',
    pending:  'bg-yellow-100 text-yellow-700',
}

const planIcons = { free: Shield, pro: Zap, pro_max: Crown }
const planHighlight = { free: false, pro: true, pro_max: false }
</script>

<template>
    <AppLayout>
        <Head title="Billing & Plans" />

        <div class="max-w-5xl px-4 py-8 space-y-10">

            <!-- Header -->
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Billing & Plans</h1>
                <p class="mt-1 text-sm text-gray-500">Manage your subscription and payment history.</p>
            </div>

            <!-- Current subscription status -->
            <div v-if="subscription || tenant.on_trial" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="font-medium text-gray-800 mb-3">Current subscription</h2>
                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <p class="text-sm text-gray-500">Plan</p>
                        <p class="font-semibold text-gray-900 capitalize">{{ tenant.plan?.name ?? 'Free' }}</p>
                    </div>
                    <div v-if="subscription">
                        <p class="text-sm text-gray-500">Status</p>
                        <span :class="['inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize', statusClasses[subscription.status] ?? 'bg-gray-100 text-gray-600']">
                            {{ subscription.status.replace('_', ' ') }}
                        </span>
                    </div>
                    <div v-if="tenant.on_trial">
                        <p class="text-sm text-gray-500">Trial</p>
                        <p class="text-sm font-medium text-amber-600">
                            {{ tenant.trial_days_left }} day{{ tenant.trial_days_left === 1 ? '' : 's' }} remaining
                        </p>
                    </div>
                    <div v-if="subscription?.current_period_end">
                        <p class="text-sm text-gray-500">{{ subscription.cancel_at_period_end ? 'Cancels' : 'Renews' }}</p>
                        <p class="text-sm font-medium text-gray-700">{{ formatDate(subscription.current_period_end) }}</p>
                    </div>
                    <div class="ml-auto flex gap-2" v-if="subscription?.status === 'active'">
                        <button
                            v-if="!subscription.cancel_at_period_end"
                            @click="cancelSubscription(false)"
                            class="text-sm text-gray-500 hover:text-gray-700 underline"
                        >Cancel at period end</button>
                        <button
                            @click="cancelSubscription(true)"
                            class="text-sm text-red-500 hover:text-red-700 underline"
                        >Cancel immediately</button>
                    </div>
                </div>
                <p v-if="subscription?.cancel_at_period_end" class="mt-2 text-xs text-amber-600">
                    Your subscription will be canceled on {{ formatDate(subscription.current_period_end) }}.
                </p>
            </div>

            <!-- Plan cards -->
            <div>
                <!-- Interval toggle -->
                <div class="flex items-center justify-center gap-3 mb-6">
                    <button
                        @click="interval = 'monthly'"
                        :class="['rounded-full px-4 py-1.5 text-sm font-medium transition-colors', interval === 'monthly' ? 'bg-gray-900 text-white' : 'text-gray-500 hover:text-gray-900']"
                    >Monthly</button>
                    <button
                        @click="interval = 'yearly'"
                        :class="['rounded-full px-4 py-1.5 text-sm font-medium transition-colors', interval === 'yearly' ? 'bg-gray-900 text-white' : 'text-gray-500 hover:text-gray-900']"
                    >Yearly <span class="text-xs text-green-600 font-semibold">Save ~17%</span></button>
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <div
                        v-for="plan in plans"
                        :key="plan.id"
                        :class="['relative rounded-2xl border p-6 flex flex-col gap-4', planHighlight[plan.code as keyof typeof planHighlight] ? 'border-blue-500 shadow-md bg-blue-50' : 'border-gray-200 bg-white shadow-sm']"
                    >
                        <div v-if="planHighlight[plan.code as keyof typeof planHighlight]" class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-blue-600 px-3 py-0.5 text-xs font-semibold text-white">Most Popular</div>

                        <div class="flex items-center gap-2">
                            <component :is="planIcons[plan.code as keyof typeof planIcons] ?? Shield" class="h-5 w-5 text-blue-600" />
                            <h3 class="font-semibold text-gray-900 text-lg">{{ plan.name }}</h3>
                        </div>

                        <div>
                            <span class="text-3xl font-bold text-gray-900">
                                {{ plan.price_monthly === 0 ? 'Free' : peso(interval === 'yearly' ? plan.price_yearly : plan.price_monthly) }}
                            </span>
                            <span v-if="plan.price_monthly > 0" class="text-sm text-gray-500">/{{ interval === 'yearly' ? 'year' : 'mo' }}</span>
                        </div>

                        <ul class="space-y-1.5 text-sm text-gray-600 flex-1">
                            <li class="flex items-center gap-2">
                                <Check class="h-4 w-4 text-green-500 shrink-0" />
                                {{ plan.max_products === null ? 'Unlimited products' : `${plan.max_products} products` }}
                            </li>
                            <li class="flex items-center gap-2">
                                <Check class="h-4 w-4 text-green-500 shrink-0" />
                                {{ plan.max_users === null ? 'Unlimited users' : `${plan.max_users} users` }}
                            </li>
                            <li v-for="feature in plan.features" :key="feature.id" class="flex items-center gap-2">
                                <Check class="h-4 w-4 text-green-500 shrink-0" />
                                {{ feature.name }}
                            </li>
                        </ul>

                        <button
                            v-if="currentPlanCode !== plan.code && plan.price_monthly > 0"
                            @click="checkout(plan)"
                            :disabled="checkoutLoading"
                            :class="['w-full rounded-lg py-2.5 text-sm font-medium transition-colors disabled:opacity-50', planHighlight[plan.code as keyof typeof planHighlight] ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-gray-900 text-white hover:bg-gray-800']"
                        >
                            {{ checkoutLoading ? 'Redirecting…' : 'Upgrade to ' + plan.name }}
                        </button>
                        <div v-else-if="currentPlanCode === plan.code" class="rounded-lg bg-green-100 py-2 text-center text-sm font-medium text-green-700">
                            Current plan<template v-if="tenant.on_trial && tenant.trial_days_left > 0"> ({{ tenant.trial_days_left }} day{{ tenant.trial_days_left === 1 ? '' : 's' }} left)</template>
                        </div>
                        <div v-else class="rounded-lg bg-gray-100 py-2 text-center text-sm text-gray-500">
                            Free forever
                        </div>
                    </div>
                </div>
            </div>

            <!-- Invoice history -->
            <div v-if="invoices.length > 0">
                <h2 class="font-medium text-gray-800 mb-3">Invoice history</h2>
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Invoice</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Date</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Amount</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="inv in invoices" :key="inv.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ inv.number }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ formatDate(inv.paid_at ?? inv.created_at) }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ peso(inv.amount_paid || inv.amount_due) }}</td>
                                <td class="px-4 py-3">
                                    <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusClasses[inv.status] ?? 'bg-gray-100 text-gray-600']">
                                        {{ inv.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
