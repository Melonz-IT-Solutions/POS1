<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import * as SessionPinController from '@/actions/App/Http/Controllers/POS/SessionPinController'

const page = usePage<{
    cashier_pin_lock: { enabled: boolean; timeout: number }
    auth: { user: { name: string } }
}>()

const locked = ref(false)
const pin = ref('')
const error = ref('')
const loading = ref(false)
let inactivityTimer: ReturnType<typeof setTimeout> | null = null

const lockConfig = page.props.cashier_pin_lock

function resetTimer() {
    if (!lockConfig.enabled) return
    if (inactivityTimer) clearTimeout(inactivityTimer)
    inactivityTimer = setTimeout(() => {
        locked.value = true
        pin.value = ''
        error.value = ''
    }, lockConfig.timeout * 60 * 1000)
}

function appendDigit(d: string) {
    if (pin.value.length < 6) pin.value += d
    if (pin.value.length === 6) submit()
}

function backspace() {
    pin.value = pin.value.slice(0, -1)
    error.value = ''
}

async function submit() {
    if (pin.value.length !== 6) return
    loading.value = true
    error.value = ''
    try {
        const res = await fetch(SessionPinController.verify().url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ pin: pin.value }),
        })
        if (!res.ok) {
            const data = await res.json()
            error.value = data?.errors?.pin?.[0] ?? 'Invalid PIN.'
            pin.value = ''
        } else {
            locked.value = false
            pin.value = ''
            resetTimer()
        }
    } catch {
        error.value = 'Network error.'
        pin.value = ''
    } finally {
        loading.value = false
    }
}

onMounted(() => {
    if (!lockConfig.enabled) return
    const events = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll']
    events.forEach(ev => window.addEventListener(ev, resetTimer, { passive: true }))
    resetTimer()
})

onUnmounted(() => {
    if (inactivityTimer) clearTimeout(inactivityTimer)
    const events = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll']
    events.forEach(ev => window.removeEventListener(ev, resetTimer))
})
</script>

<template>
    <Transition name="fade">
        <div
            v-if="locked"
            class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-gray-900/95 backdrop-blur-sm"
        >
            <div class="w-full max-w-xs rounded-2xl bg-white p-8 shadow-2xl dark:bg-gray-800">
                <div class="mb-6 text-center">
                    <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700">
                        <svg class="h-7 w-7 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">POS Locked</h2>
                    <p class="mt-1 text-sm text-gray-500">Enter your PIN to continue</p>
                </div>

                <!-- PIN dots -->
                <div class="mb-5 flex justify-center gap-3">
                    <div
                        v-for="i in 6"
                        :key="i"
                        class="h-3 w-3 rounded-full border-2 transition-all"
                        :class="pin.length >= i
                            ? 'border-indigo-500 bg-indigo-500'
                            : 'border-gray-300 dark:border-gray-600'"
                    />
                </div>

                <p v-if="error" class="mb-3 text-center text-sm text-red-500">{{ error }}</p>

                <!-- Number pad -->
                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="d in ['1','2','3','4','5','6','7','8','9','','0','⌫']"
                        :key="d"
                        :disabled="d === '' || loading"
                        class="flex h-12 items-center justify-center rounded-xl text-lg font-medium transition-colors disabled:invisible"
                        :class="d === '⌫'
                            ? 'bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400'
                            : 'bg-gray-100 text-gray-900 hover:bg-gray-200 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600'"
                        @click="d === '⌫' ? backspace() : appendDigit(d)"
                    >
                        {{ d }}
                    </button>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
