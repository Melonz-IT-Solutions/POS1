<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { CheckCircle2, Circle, X, ArrowRight, Rocket } from '@lucide/vue'
import * as OnboardingController from '@/actions/App/Http/Controllers/OnboardingController'
import onboarding from '@/routes/onboarding'

interface Step {
    key: string
    done: boolean
    href: string | null
}

interface OnboardingProgress {
    steps: Step[]
    completed: number
    total: number
    percent: number
    all_done: boolean
}

defineProps<{ progress: OnboardingProgress }>()

const stepLabels: Record<string, string> = {
    store_created:      'Create your store',
    product_added:      'Add your first product',
    receipt_configured: 'Configure your receipt',
    cashier_invited:    'Invite a cashier',
    first_sale:         'Complete your first sale',
    plan_upgraded:      'Upgrade to a paid plan',
}

function dismiss() {
    router.post(OnboardingController.dismiss.url())
}
</script>

<template>
    <div class="rounded-xl border p-5 space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Rocket class="h-4 w-4 text-primary" />
                <h2 class="text-sm font-semibold">Getting Started</h2>
            </div>
            <button
                @click="dismiss"
                class="text-muted-foreground hover:text-foreground transition-colors"
                title="Dismiss checklist"
            >
                <X class="h-4 w-4" />
            </button>
        </div>

        <!-- Progress -->
        <div class="space-y-1.5">
            <div class="flex justify-between text-xs text-muted-foreground">
                <span>{{ progress.completed }} of {{ progress.total }} steps</span>
                <span>{{ progress.percent }}%</span>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                <div class="h-full rounded-full bg-indigo-500 transition-all" :style="{ width: `${progress.percent}%` }" />
            </div>
        </div>

        <!-- Steps (compact) -->
        <ul class="space-y-2">
            <li
                v-for="step in progress.steps"
                :key="step.key"
                class="flex items-center gap-2.5"
            >
                <CheckCircle2 v-if="step.done" class="h-4 w-4 shrink-0 text-green-500" />
                <Circle v-else class="h-4 w-4 shrink-0 text-muted-foreground/40" />
                <span :class="['text-xs flex-1', step.done ? 'line-through text-muted-foreground' : 'text-foreground']">
                    {{ stepLabels[step.key] ?? step.key }}
                </span>
                <a
                    v-if="!step.done && step.href"
                    :href="step.href"
                    class="text-primary hover:underline shrink-0"
                >
                    <ArrowRight class="h-3.5 w-3.5" />
                </a>
            </li>
        </ul>

        <!-- Footer link -->
        <a
            :href="onboarding.show.url()"
            class="block text-center text-xs text-primary hover:underline pt-1"
        >
            View full checklist
        </a>
    </div>
</template>
