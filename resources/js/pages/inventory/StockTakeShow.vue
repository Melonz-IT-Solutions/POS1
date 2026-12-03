<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head } from '@inertiajs/vue3'
import * as StockTakeController from '@/actions/App/Http/Controllers/Admin/StockTakeController'
import { ref, computed } from 'vue'

interface Product { id: number; name: string; sku: string; stock_quantity: number }
interface StockTakeItem {
    id: number
    product_id: number
    product: Product
    expected_quantity: number
    counted_quantity: number
    variance: number
}
interface StockTake {
    id: number
    reference: string
    status: 'open' | 'closed'
    notes: string | null
    opened_by: { name: string }
    closed_by: { name: string } | null
    closed_at: string | null
    items: StockTakeItem[]
}

const props = defineProps<{
    stockTake: StockTake
    products: Product[]
}>()

const items = ref<StockTakeItem[]>(props.stockTake.items)
const selectedProductId = ref<number | null>(null)
const countedQty = ref(0)
const saving = ref(false)
const closing = ref(false)
const status = ref(props.stockTake.status)
const error = ref('')

const totalVariance = computed(() => items.value.reduce((s, i) => s + i.variance, 0))

async function save() {
    if (!selectedProductId.value) return
    saving.value = true
    error.value = ''
    try {
        const res = await fetch(StockTakeController.upsertItem(props.stockTake.id).url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ product_id: selectedProductId.value, counted_quantity: countedQty.value }),
        })
        const data = await res.json()
        if (!res.ok) { error.value = data?.message ?? 'Error saving.'; return }
        const idx = items.value.findIndex(i => i.product_id === data.item.product_id)
        if (idx >= 0) items.value[idx] = data.item
        else items.value.push(data.item)
        selectedProductId.value = null
        countedQty.value = 0
    } catch {
        error.value = 'Network error.'
    } finally {
        saving.value = false
    }
}

async function closeStockTake() {
    if (!confirm('Close this stock take? Variances will be applied to inventory.')) return
    closing.value = true
    try {
        const res = await fetch(StockTakeController.close(props.stockTake.id).url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
        if (!res.ok) { const d = await res.json(); error.value = d?.message ?? 'Error closing.'; return }
        status.value = 'closed'
    } catch {
        error.value = 'Network error.'
    } finally {
        closing.value = false
    }
}

function selectProduct(id: number) {
    selectedProductId.value = id
    const existing = items.value.find(i => i.product_id === id)
    countedQty.value = existing?.counted_quantity ?? 0
}
</script>

<template>
    <Head :title="`Stock Take ${stockTake.reference}`" />
    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold">{{ stockTake.reference }}</h1>
                    <p class="text-sm text-gray-500">Opened by {{ stockTake.opened_by.name }}</p>
                </div>
                <button
                    v-if="status === 'open'"
                    :disabled="closing || items.length === 0"
                    class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-50"
                    @click="closeStockTake"
                >Close &amp; Apply</button>
                <span v-else class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-600">Closed</span>
            </div>
        </template>

        <div class="grid gap-6 p-6 lg:grid-cols-3">
            <!-- Add / edit item -->
            <div v-if="status === 'open'" class="rounded-xl border p-5 dark:border-gray-700">
                <h2 class="mb-4 font-medium">Record Count</h2>
                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Product</label>
                        <select
                            class="w-full rounded-lg border px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            @change="selectProduct(Number(($event.target as HTMLSelectElement).value))"
                        >
                            <option value="">— select —</option>
                            <option v-for="p in products" :key="p.id" :value="p.id">
                                {{ p.name }} ({{ p.sku }}) — on hand: {{ p.stock_quantity }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-500">Counted Qty</label>
                        <input
                            v-model.number="countedQty"
                            type="number"
                            min="0"
                            class="w-full rounded-lg border px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                    </div>
                    <p v-if="error" class="text-xs text-red-500">{{ error }}</p>
                    <button
                        :disabled="!selectedProductId || saving"
                        class="w-full rounded-lg bg-indigo-600 py-2 text-sm font-medium text-white disabled:opacity-50"
                        @click="save"
                    >Save Count</button>
                </div>
            </div>

            <!-- Variance summary -->
            <div class="lg:col-span-2">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-medium">Counted Items ({{ items.length }})</h2>
                    <span class="text-sm" :class="totalVariance === 0 ? 'text-gray-400' : totalVariance > 0 ? 'text-green-600' : 'text-red-600'">
                        Net variance: {{ totalVariance > 0 ? '+' : '' }}{{ totalVariance }}
                    </span>
                </div>
                <div class="overflow-hidden rounded-xl border dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-500">Product</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-500">Expected</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-500">Counted</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-500">Variance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y dark:divide-gray-700">
                            <tr v-for="item in items" :key="item.id">
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ item.product.name }}</div>
                                    <div class="text-xs text-gray-400">{{ item.product.sku }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">{{ item.expected_quantity }}</td>
                                <td class="px-4 py-3 text-right">{{ item.counted_quantity }}</td>
                                <td class="px-4 py-3 text-right font-medium"
                                    :class="item.variance > 0 ? 'text-green-600' : item.variance < 0 ? 'text-red-600' : 'text-gray-400'">
                                    {{ item.variance > 0 ? '+' : '' }}{{ item.variance }}
                                </td>
                            </tr>
                            <tr v-if="!items.length">
                                <td colspan="4" class="px-4 py-8 text-center text-gray-400">No items recorded yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
