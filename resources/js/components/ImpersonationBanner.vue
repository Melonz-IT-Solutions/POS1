<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { UserCog, LogOut, Clock } from '@lucide/vue'
import impersonate from '@/routes/impersonate'

const page = usePage()

interface ImpersonatingData {
    original_name: string
    tenant_name: string
    expires_at: number | null
}

const impersonating = computed(() => page.props.impersonating as ImpersonatingData | null)

// ── Countdown timer ──────────────────────────────────────────────────────────

const secondsLeft = ref(0)
let timer: ReturnType<typeof setInterval> | null = null

function computeSecondsLeft() {
    if (!impersonating.value?.expires_at) return 0
    return Math.max(0, impersonating.value.expires_at - Math.floor(Date.now() / 1000))
}

function startTimer() {
    secondsLeft.value = computeSecondsLeft()
    timer = setInterval(() => {
        secondsLeft.value = computeSecondsLeft()
        if (secondsLeft.value === 0 && timer) {
            clearInterval(timer)
            timer = null
        }
    }, 1000)
}

onMounted(() => { if (impersonating.value) startTimer() })
onUnmounted(() => { if (timer) clearInterval(timer) })

const countdownLabel = computed(() => {
    const s = secondsLeft.value
    if (s <= 0) return 'Expired'
    const m = Math.floor(s / 60)
    const sec = s % 60
    return `${m}:${String(sec).padStart(2, '0')}`
})

const isExpiringSoon = computed(() => secondsLeft.value > 0 && secondsLeft.value <= 300) // ≤5 min

function stop() {
    router.post(impersonate.stop.url())
}
</script>

<template>
    <div
        v-if="impersonating"
        :class="[
            'flex items-center justify-between gap-3 border-b px-4 py-2 text-sm',
            isExpiringSoon
                ? 'border-red-300 bg-red-50 text-red-900'
                : 'border-amber-300 bg-amber-50 text-amber-900',
        ]"
    >
        <div class="flex items-center gap-2 min-w-0">
            <UserCog class="h-4 w-4 shrink-0" :class="isExpiringSoon ? 'text-red-600' : 'text-amber-700'" />
            <span class="truncate">
                Impersonating <strong>{{ impersonating.tenant_name }}</strong>
                <span :class="isExpiringSoon ? 'text-red-600' : 'text-amber-600'"> — as {{ impersonating.original_name }}</span>
            </span>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <!-- Expiry countdown -->
            <span
                v-if="impersonating.expires_at"
                :class="[
                    'inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-mono font-medium',
                    isExpiringSoon ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700',
                ]"
                title="Session expires at this time"
            >
                <Clock class="h-3 w-3" />
                {{ countdownLabel }}
            </span>

            <button
                @click="stop"
                :class="[
                    'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-medium transition-colors',
                    isExpiringSoon
                        ? 'border-red-300 bg-red-100 text-red-900 hover:bg-red-200'
                        : 'border-amber-300 bg-amber-100 text-amber-900 hover:bg-amber-200',
                ]"
            >
                <LogOut class="h-3 w-3" />
                Stop impersonating
            </button>
        </div>
    </div>
</template>
