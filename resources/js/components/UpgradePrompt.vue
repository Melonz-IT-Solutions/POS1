<script setup lang="ts">
import { Lock, TrendingUp } from '@lucide/vue'
import billing from '@/routes/billing'

const props = withDefaults(defineProps<{
    feature?: string
    message?: string
    compact?: boolean
}>(), {
    message: 'This feature is not available on your current plan.',
    compact: false,
})
</script>

<template>
    <!-- Compact inline lock badge (e.g. next to a nav item) -->
    <span
        v-if="compact"
        class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-700"
    >
        <Lock class="h-3 w-3" />
        Upgrade
    </span>

    <!-- Full-page / card prompt -->
    <div
        v-else
        class="flex flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-amber-300 bg-amber-50 p-10 text-center"
    >
        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-100">
            <Lock class="h-6 w-6 text-amber-600" />
        </div>

        <div class="space-y-1">
            <p class="font-semibold text-gray-900">Feature locked</p>
            <p class="text-sm text-gray-500 max-w-xs">{{ message }}</p>
        </div>

        <a
            :href="billing.index.url()"
            class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-amber-600"
        >
            <TrendingUp class="h-4 w-4" />
            Upgrade plan
        </a>
    </div>
</template>
