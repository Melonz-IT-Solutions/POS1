<script setup lang="ts">
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { X, AlertTriangle, Clock, CreditCard, TrendingUp } from '@lucide/vue'
import billing from '@/routes/billing'
import type { TenantSharedProps } from '@/types/global'

const page = usePage()
const tenant = computed(() => page.props.tenant as TenantSharedProps | null)

type BannerType = 'trial' | 'past_due' | 'canceled' | 'expired' | 'pending'

interface Banner {
    type: BannerType
    icon: typeof AlertTriangle
    message: string
    cta: string
    ctaUrl: string
    variant: 'warning' | 'danger' | 'info'
}

const dismissed = ref<Set<BannerType>>(new Set())

const activeBanner = computed((): Banner | null => {
    const t = tenant.value
    if (!t) return null

    const sub = t.subscription_status

    // 1. Past-due subscription — most urgent
    if (sub === 'past_due' && !dismissed.value.has('past_due')) {
        return {
            type: 'past_due',
            icon: AlertTriangle,
            message: 'Your subscription payment is past due. Some features may be restricted.',
            cta: 'Update payment',
            ctaUrl: billing.index.url(),
            variant: 'danger',
        }
    }

    // 2. Canceled subscription
    if (sub === 'canceled' && !dismissed.value.has('canceled')) {
        return {
            type: 'canceled',
            icon: AlertTriangle,
            message: 'Your subscription has been canceled. Resubscribe to restore full access.',
            cta: 'Resubscribe',
            ctaUrl: billing.index.url(),
            variant: 'danger',
        }
    }

    // 3. Expired subscription
    if (sub === 'expired' && !dismissed.value.has('expired')) {
        return {
            type: 'expired',
            icon: AlertTriangle,
            message: 'Your subscription has expired. Renew now to continue using all features.',
            cta: 'Renew now',
            ctaUrl: billing.index.url(),
            variant: 'danger',
        }
    }

    // 4. Trial ending soon (≤ 7 days)
    if (t.on_trial && t.trial_days_left <= 7 && !dismissed.value.has('trial')) {
        const days = t.trial_days_left
        return {
            type: 'trial',
            icon: Clock,
            message: days === 0
                ? 'Your free trial ends today!'
                : `Your free trial ends in ${days} day${days === 1 ? '' : 's'}.`,
            cta: 'Upgrade now',
            ctaUrl: billing.index.url(),
            variant: 'warning',
        }
    }

    return null
})

function dismiss() {
    if (activeBanner.value) {
        dismissed.value.add(activeBanner.value.type)
    }
}

const variantClasses = {
    warning: 'bg-amber-50 border-amber-200 text-amber-900',
    danger:  'bg-red-50 border-red-200 text-red-900',
    info:    'bg-blue-50 border-blue-200 text-blue-900',
}

const ctaClasses = {
    warning: 'bg-amber-100 hover:bg-amber-200 text-amber-900 border-amber-300',
    danger:  'bg-red-100 hover:bg-red-200 text-red-900 border-red-300',
    info:    'bg-blue-100 hover:bg-blue-200 text-blue-900 border-blue-300',
}
</script>

<template>
    <transition
        enter-active-class="transition-all duration-300 ease-out"
        enter-from-class="-translate-y-full opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition-all duration-200 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="-translate-y-full opacity-0"
    >
        <div
            v-if="activeBanner"
            :class="['flex items-center justify-between gap-3 border-b px-4 py-2.5 text-sm', variantClasses[activeBanner.variant]]"
        >
            <div class="flex items-center gap-2 min-w-0">
                <component :is="activeBanner.icon" class="h-4 w-4 shrink-0" />
                <span class="truncate">{{ activeBanner.message }}</span>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a
                    :href="activeBanner.ctaUrl"
                    :class="['inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors', ctaClasses[activeBanner.variant]]"
                >
                    <TrendingUp class="h-3 w-3" />
                    {{ activeBanner.cta }}
                </a>
                <button
                    @click="dismiss"
                    class="rounded p-0.5 opacity-60 hover:opacity-100 transition-opacity"
                    aria-label="Dismiss"
                >
                    <X class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </transition>
</template>
