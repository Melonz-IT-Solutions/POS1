<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import * as StockTakeController from '@/actions/App/Http/Controllers/Admin/StockTakeController'
import { ref } from 'vue'

interface StockTakeSummary {
    id: number
    reference: string
    status: 'open' | 'closed'
    notes: string | null
    opened_by: { name: string }
    closed_by: { name: string } | null
    closed_at: string | null
    created_at: string
}

defineProps<{
    stockTakes: { data: StockTakeSummary[]; links: any[] }
}>()

const creating = ref(false)
const form = useForm({ notes: '' })

function create() {
    form.post(StockTakeController.store(), {
        onSuccess: () => { creating.value = false; form.reset() },
    })
}
</script>

<template>
    <Head title="Stock Takes" />
    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold">Stock Takes</h1>
                <button
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    @click="creating = true"
                >New Stock Take</button>
            </div>
        </template>

        <!-- Create dialog -->
        <div v-if="creating" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-gray-800">
                <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">New Stock Take</h2>
                <textarea
                    v-model="form.notes"
                    class="w-full rounded-lg border px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                    rows="3"
                    placeholder="Notes (optional)"
                />
                <p v-if="form.errors.notes" class="mt-1 text-xs text-red-500">{{ form.errors.notes }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button class="rounded-lg border px-4 py-2 text-sm" @click="creating = false">Cancel</button>
                    <button
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50"
                        :disabled="form.processing"
                        @click="create"
                    >Create</button>
                </div>
            </div>
        </div>

        <div class="p-6">
            <div class="overflow-hidden rounded-xl border dark:border-gray-700">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Reference</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Opened By</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Date</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Closed By</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        <tr v-for="st in stockTakes.data" :key="st.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 font-mono font-medium">{{ st.reference }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-medium"
                                    :class="st.status === 'open'
                                        ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                        : 'bg-gray-100 text-gray-600 dark:bg-gray-700'"
                                >{{ st.status }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ st.opened_by.name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ new Date(st.created_at).toLocaleDateString() }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ st.closed_by?.name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    :href="StockTakeController.show(st.id).url"
                                    class="text-indigo-600 hover:underline dark:text-indigo-400"
                                >View</a>
                            </td>
                        </tr>
                        <tr v-if="!stockTakes.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-gray-400">No stock takes yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
