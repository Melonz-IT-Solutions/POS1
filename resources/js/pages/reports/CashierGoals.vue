<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import * as CashierGoalController from '@/actions/App/Http/Controllers/Admin/CashierGoalController'

interface GoalRow {
    cashier_id: number
    cashier_name: string
    target_amount: number
    actual_amount: number
    progress_pct: number | null
}

const props = defineProps<{
    rows: GoalRow[]
    period: string
}>()

const period = ref(props.period)
const editingId = ref<number | null>(null)
const editTarget = ref(0)
const saving = ref(false)
const error = ref('')

function formatAmount(cents: number): string {
    return '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 2 })
}

function changePeriod() {
    router.get(CashierGoalController.index({ query: { period: period.value } }), { preserveState: true })
}

function startEdit(row: GoalRow) {
    editingId.value = row.cashier_id
    editTarget.value = row.target_amount / 100
    error.value = ''
}

async function saveGoal(row: GoalRow) {
    saving.value = true
    error.value = ''
    try {
        const res = await fetch(CashierGoalController.upsert().url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
                cashier_id:    row.cashier_id,
                period:        period.value,
                target_amount: Math.round(editTarget.value * 100),
            }),
        })
        if (!res.ok) { const d = await res.json(); error.value = d?.message ?? 'Error saving.'; return }
        row.target_amount = Math.round(editTarget.value * 100)
        row.progress_pct  = row.target_amount > 0
            ? Math.min(100, Math.round(row.actual_amount / row.target_amount * 100))
            : null
        editingId.value = null
    } catch {
        error.value = 'Error saving.'
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <Head title="Cashier Goals" />
    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Cashier Sales Goals</h1>
                <input
                    v-model="period"
                    type="month"
                    class="rounded-lg border px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    @change="changePeriod"
                />
            </div>
        </template>

        <div class="p-6">
            <p v-if="error" class="mb-3 text-sm text-red-500">{{ error }}</p>
            <div class="overflow-hidden rounded-xl border dark:border-gray-700">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Cashier</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Target</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Actual</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500 w-48">Progress</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        <tr v-for="row in rows" :key="row.cashier_id">
                            <td class="px-4 py-3 font-medium">{{ row.cashier_name }}</td>
                            <td class="px-4 py-3 text-right">
                                <span v-if="editingId !== row.cashier_id">
                                    {{ row.target_amount ? formatAmount(row.target_amount) : '—' }}
                                </span>
                                <input
                                    v-else
                                    v-model.number="editTarget"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="w-28 rounded border px-2 py-1 text-right text-sm dark:border-gray-600 dark:bg-gray-700"
                                    @keyup.enter="saveGoal(row)"
                                    @keyup.esc="editingId = null"
                                />
                            </td>
                            <td class="px-4 py-3 text-right">{{ formatAmount(row.actual_amount) }}</td>
                            <td class="px-4 py-3">
                                <div v-if="row.progress_pct !== null" class="flex items-center gap-2">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="row.progress_pct >= 100 ? 'bg-green-500' : row.progress_pct >= 70 ? 'bg-yellow-400' : 'bg-red-400'"
                                            :style="{ width: `${row.progress_pct}%` }"
                                        />
                                    </div>
                                    <span class="w-10 text-right text-xs text-gray-500">{{ row.progress_pct }}%</span>
                                </div>
                                <span v-else class="text-gray-400 text-xs">No target</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button
                                    v-if="editingId !== row.cashier_id"
                                    class="text-xs text-indigo-600 hover:underline dark:text-indigo-400"
                                    @click="startEdit(row)"
                                >Set Target</button>
                                <div v-else class="flex justify-end gap-2">
                                    <button
                                        class="text-xs text-green-600 hover:underline"
                                        :disabled="saving"
                                        @click="saveGoal(row)"
                                    >Save</button>
                                    <button
                                        class="text-xs text-gray-500 hover:underline"
                                        @click="editingId = null"
                                    >Cancel</button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400">No cashiers found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
