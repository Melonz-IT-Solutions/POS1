<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import {
    CheckCircle2, Circle, Store, Package, Receipt, Users, ShoppingCart, CreditCard, ArrowRight, Rocket,
} from '@lucide/vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import * as OnboardingController from '@/actions/App/Http/Controllers/OnboardingController'
import { dashboard } from '@/routes'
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

const props = defineProps<{
    progress: OnboardingProgress | null
}>()

const stepMeta: Record<string, { label: string; description: string; icon: unknown }> = {
    store_created:     { label: 'Create your store',       description: 'Your store account has been created and is ready to go.', icon: Store },
    product_added:     { label: 'Add your first product',  description: 'Add a product to your catalog so you can start selling.', icon: Package },
    receipt_configured:{ label: 'Configure your receipt',  description: 'Set your store name and receipt details in Settings.', icon: Receipt },
    cashier_invited:   { label: 'Invite a cashier',        description: 'Add a team member so they can process sales at the POS.', icon: Users },
    first_sale:        { label: 'Complete your first sale', description: 'Open the POS terminal and ring up your first transaction.', icon: ShoppingCart },
    plan_upgraded:     { label: 'Upgrade to a paid plan',  description: 'Unlock full features by upgrading from your trial.', icon: CreditCard },
}

function dismiss() {
    router.post(OnboardingController.dismiss.url())
}
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Dashboard', href: dashboard() }, { title: 'Getting Started', href: onboarding.show.url() }]">
        <div class="max-w-2xl mx-auto p-6 space-y-6">

            <!-- Header -->
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <Rocket class="h-6 w-6 text-primary" />
                    <h1 class="text-2xl font-bold">Getting Started</h1>
                </div>
                <p class="text-muted-foreground text-sm">
                    Complete these steps to get the most out of your POS system.
                </p>
            </div>

            <template v-if="progress">
                <!-- Progress bar -->
                <div class="rounded-xl border p-5 space-y-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-medium">{{ progress.completed }} of {{ progress.total }} completed</span>
                        <span class="text-muted-foreground font-medium">{{ progress.percent }}%</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                        <div class="h-full rounded-full bg-indigo-500 transition-all" :style="{ width: `${progress.percent}%` }" />
                    </div>
                    <p v-if="progress.all_done" class="text-sm text-green-600 font-medium">
                        All done! Your store is fully set up.
                    </p>
                </div>

                <!-- Steps -->
                <div class="rounded-xl border divide-y">
                    <div
                        v-for="step in progress.steps"
                        :key="step.key"
                        class="flex items-center gap-4 p-4"
                    >
                        <component
                            :is="step.done ? CheckCircle2 : Circle"
                            :class="step.done ? 'text-green-500' : 'text-muted-foreground/40'"
                            class="h-5 w-5 shrink-0"
                        />

                        <div class="flex-1 min-w-0">
                            <p :class="['text-sm font-medium', step.done ? 'line-through text-muted-foreground' : '']">
                                {{ stepMeta[step.key]?.label ?? step.key }}
                            </p>
                            <p class="text-xs text-muted-foreground mt-0.5">
                                {{ stepMeta[step.key]?.description }}
                            </p>
                        </div>

                        <a
                            v-if="!step.done && step.href"
                            :href="step.href"
                            class="inline-flex items-center gap-1 text-xs text-primary hover:underline shrink-0"
                        >
                            Go <ArrowRight class="h-3 w-3" />
                        </a>
                        <span v-else-if="step.done" class="text-xs text-green-600 font-medium shrink-0">Done</span>
                    </div>
                </div>

                <!-- Dismiss -->
                <div class="flex justify-end">
                    <Button variant="ghost" size="sm" @click="dismiss">
                        Dismiss checklist
                    </Button>
                </div>
            </template>

            <div v-else class="text-center text-muted-foreground py-12 text-sm">
                Onboarding checklist not available.
            </div>

        </div>
    </AppLayout>
</template>
