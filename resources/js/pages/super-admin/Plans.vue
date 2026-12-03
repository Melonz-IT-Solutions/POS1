<script setup lang="ts">
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { Check, Pencil, ToggleLeft, ToggleRight, Users } from '@lucide/vue'
import * as PlanController from '@/actions/App/Http/Controllers/SuperAdmin/PlanController'
import superAdmin from '@/routes/super-admin'

interface PlanRow {
    id: number
    code: string
    name: string
    price_monthly: number
    price_yearly: number
    max_products: number | null
    max_users: number | null
    is_active: boolean
    sort_order: number
    tenant_count: number
    feature_count: number
}

defineProps<{
    plans: PlanRow[]
    total_features: number
}>()

function peso(cents: number) {
    if (cents === 0) return 'Free'
    return '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 0 })
}

function toggle(plan: PlanRow) {
    const action = plan.is_active ? 'deactivate' : 'activate'
    if (!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} plan "${plan.name}"?`)) return
    router.post(PlanController.toggle.url(plan.id))
}
</script>

<template>
    <AppLayout>
        <Head title="Super Admin — Plans" />

        <div class="max-w-5xl px-4 py-8 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Plans</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Manage pricing, limits, and features for each subscription tier.
                    </p>
                </div>
                <a
                    :href="superAdmin.dashboard.url()"
                    class="text-sm text-gray-500 hover:text-gray-900"
                >← Dashboard</a>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Plan</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Monthly</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Yearly</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Limits</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Features</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Tenants</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="plan in plans" :key="plan.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div>
                                    <span class="font-medium text-gray-900">{{ plan.name }}</span>
                                    <span class="ml-2 text-xs text-gray-400 font-mono">{{ plan.code }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-medium text-gray-700">{{ peso(plan.price_monthly) }}</td>
                            <td class="px-4 py-3 font-medium text-gray-700">{{ peso(plan.price_yearly) }}</td>
                            <td class="px-4 py-3 text-gray-600 text-xs space-y-0.5">
                                <div>{{ plan.max_products === null ? '∞ products' : `${plan.max_products} products` }}</div>
                                <div>{{ plan.max_users === null ? '∞ users' : `${plan.max_users} users` }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 text-xs text-gray-600">
                                    <Check class="h-3.5 w-3.5 text-green-500" />
                                    {{ plan.feature_count }} / {{ total_features }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 text-xs text-gray-600">
                                    <Users class="h-3.5 w-3.5" />
                                    {{ plan.tenant_count }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', plan.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500']">
                                    {{ plan.is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 justify-end">
                                    <a
                                        :href="PlanController.edit.url(plan.id)"
                                        class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 transition-colors"
                                    >
                                        <Pencil class="h-3 w-3" />
                                        Edit
                                    </a>
                                    <button
                                        @click="toggle(plan)"
                                        class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50 transition-colors"
                                    >
                                        <component :is="plan.is_active ? ToggleRight : ToggleLeft" class="h-3.5 w-3.5" />
                                        {{ plan.is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
