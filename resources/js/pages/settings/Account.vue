<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { AlertTriangle, Clock, CreditCard, Package, Users, CheckCircle2 } from '@lucide/vue'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AccountController from '@/actions/App/Http/Controllers/Settings/AccountController'
import { show as accountShow } from '@/routes/account'
import billing from '@/routes/billing'

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Account', href: accountShow() }],
    },
})

interface TenantInfo {
    id: number
    name: string
    slug: string
    status: string
    on_trial: boolean
    trial_days_left: number
    plan: { name: string; code: string; price_monthly: number } | null
}

interface UsageInfo {
    products: number
    product_limit: number | null
    users: number
    user_limit: number | null
}

const props = defineProps<{
    tenant: TenantInfo
    usage: UsageInfo
}>()

const form = useForm({ name: props.tenant.name })

function save() {
    form.patch(AccountController.update.url())
}

function usagePct(used: number, limit: number | null): number {
    if (limit === null || limit === 0) return 0
    return Math.min(100, Math.round((used / limit) * 100))
}

function usageLabel(used: number, limit: number | null): string {
    return limit === null ? `${used} / unlimited` : `${used} / ${limit}`
}

function usageColor(pct: number): string {
    if (pct >= 90) return 'bg-red-500'
    if (pct >= 70) return 'bg-amber-500'
    return 'bg-green-500'
}

const planStatusClass: Record<string, string> = {
    active:    'bg-green-100 text-green-700',
    trialing:  'bg-blue-100 text-blue-700',
    past_due:  'bg-red-100 text-red-700',
    canceled:  'bg-gray-100 text-gray-500',
    suspended: 'bg-red-100 text-red-700',
}
</script>

<template>
    <Head title="Account" />

    <h1 class="sr-only">Account</h1>

    <div class="flex flex-col space-y-8">

        <!-- Store name -->
        <div>
            <Heading
                variant="small"
                title="Store name"
                description="The public display name for your store."
            />

            <form @submit.prevent="save" class="space-y-4 mt-4">
                <div class="grid gap-2 max-w-sm">
                    <Label for="store-name">Store name</Label>
                    <Input
                        id="store-name"
                        v-model="form.name"
                        type="text"
                        required
                        minlength="2"
                        maxlength="100"
                        placeholder="Your Store Name"
                    />
                    <p class="text-xs text-muted-foreground font-mono">{{ tenant.slug }}.pos1.ph</p>
                    <InputError :message="form.errors.name" />
                </div>

                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Saving…' : 'Save store name' }}
                </Button>
            </form>
        </div>

        <!-- Current plan -->
        <div>
            <Heading
                variant="small"
                title="Subscription"
                description="Your current plan and billing status."
            />

            <div class="mt-4 rounded-xl border p-5 space-y-4 max-w-lg">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <CreditCard class="h-4 w-4 text-primary" />
                        </div>
                        <div>
                            <p class="font-semibold text-sm">{{ tenant.plan?.name ?? 'Free' }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ tenant.plan?.price_monthly === 0 || !tenant.plan ? 'Free forever' : `₱${((tenant.plan.price_monthly) / 100).toLocaleString('en-PH')} / mo` }}
                            </p>
                        </div>
                    </div>

                    <span
                        v-if="tenant.on_trial"
                        :class="['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium', planStatusClass['trialing']]"
                    >
                        <Clock class="h-3 w-3" />
                        {{ tenant.trial_days_left }}d trial left
                    </span>
                    <span
                        v-else-if="tenant.status === 'suspended'"
                        :class="['inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium', planStatusClass['suspended']]"
                    >
                        Suspended
                    </span>
                    <span v-else :class="['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium', planStatusClass['active']]">
                        <CheckCircle2 class="h-3 w-3" />
                        Active
                    </span>
                </div>

                <div v-if="tenant.on_trial && tenant.trial_days_left <= 7" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    <AlertTriangle class="inline h-3.5 w-3.5 mr-1" />
                    Your trial ends in {{ tenant.trial_days_left }} day{{ tenant.trial_days_left === 1 ? '' : 's' }}. Upgrade to keep all features.
                </div>

                <a
                    :href="billing.index.url()"
                    class="inline-flex items-center gap-1.5 text-xs text-primary hover:underline font-medium"
                >
                    <CreditCard class="h-3.5 w-3.5" />
                    Manage billing & upgrade plan →
                </a>
            </div>
        </div>

        <!-- Usage meters -->
        <div>
            <Heading
                variant="small"
                title="Plan usage"
                description="Resources consumed against your current plan limits."
            />

            <div class="mt-4 grid gap-4 sm:grid-cols-2 max-w-lg">

                <!-- Products -->
                <div class="rounded-xl border p-4 space-y-3">
                    <div class="flex items-center gap-2">
                        <Package class="h-4 w-4 text-muted-foreground" />
                        <span class="text-sm font-medium">Products</span>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex justify-between text-xs text-muted-foreground">
                            <span>{{ usageLabel(usage.products, usage.product_limit) }}</span>
                            <span v-if="usage.product_limit !== null">{{ usagePct(usage.products, usage.product_limit) }}%</span>
                        </div>
                        <div v-if="usage.product_limit !== null" class="h-1.5 w-full rounded-full bg-muted overflow-hidden">
                            <div
                                :class="['h-full rounded-full transition-all', usageColor(usagePct(usage.products, usage.product_limit))]"
                                :style="{ width: usagePct(usage.products, usage.product_limit) + '%' }"
                            />
                        </div>
                        <p v-else class="text-xs text-green-600">Unlimited</p>
                    </div>
                </div>

                <!-- Users -->
                <div class="rounded-xl border p-4 space-y-3">
                    <div class="flex items-center gap-2">
                        <Users class="h-4 w-4 text-muted-foreground" />
                        <span class="text-sm font-medium">Users</span>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex justify-between text-xs text-muted-foreground">
                            <span>{{ usageLabel(usage.users, usage.user_limit) }}</span>
                            <span v-if="usage.user_limit !== null">{{ usagePct(usage.users, usage.user_limit) }}%</span>
                        </div>
                        <div v-if="usage.user_limit !== null" class="h-1.5 w-full rounded-full bg-muted overflow-hidden">
                            <div
                                :class="['h-full rounded-full transition-all', usageColor(usagePct(usage.users, usage.user_limit))]"
                                :style="{ width: usagePct(usage.users, usage.user_limit) + '%' }"
                            />
                        </div>
                        <p v-else class="text-xs text-green-600">Unlimited</p>
                    </div>
                </div>

            </div>
        </div>

    </div>
</template>
