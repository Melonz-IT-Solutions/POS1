<script setup lang="ts">
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import superAdmin from '@/routes/super-admin'

interface Plan { id: number; code: string; name: string }
interface Tenant {
    id: number; name: string; slug: string; status: string
    users_count: number
    plan: Plan | null
    owner: { name: string; email: string } | null
    trial_ends_at: string | null
    created_at: string
}

const planBadge: Record<string, string> = {
    free:    'bg-gray-100 text-gray-600',
    pro:     'bg-indigo-100 text-indigo-700',
    pro_max: 'bg-purple-100 text-purple-700',
}

const props = defineProps<{
    tenants: { data: Tenant[]; links: any[]; meta: any }
    plans: Plan[]
    filters: { search?: string; plan?: string; status?: string }
}>()

const search = ref(props.filters.search ?? '')
const plan   = ref(props.filters.plan ?? '')
const status = ref(props.filters.status ?? '')

let timer: ReturnType<typeof setTimeout>
watch([search, plan, status], () => {
    clearTimeout(timer)
    timer = setTimeout(() => {
        router.get(superAdmin.tenants.index.url(), {
            search: search.value || undefined,
            plan:   plan.value  || undefined,
            status: status.value || undefined,
        }, { preserveState: true, replace: true })
    }, 350)
})

function formatDate(d: string) {
    return new Date(d).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })
}

const statusColors: Record<string, string> = {
    active:    'bg-green-100 text-green-700',
    suspended: 'bg-red-100 text-red-700',
    inactive:  'bg-gray-100 text-gray-500',
}
</script>

<template>
    <AppLayout>
        <Head title="Super Admin — Tenants" />

        <div class="max-w-6xl px-4 py-8 space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-semibold text-gray-900">All Tenants</h1>
                <span class="text-sm text-gray-500">{{ tenants.meta?.total ?? tenants.data.length }} total</span>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-3">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Search name or slug…"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 w-56"
                />
                <select
                    v-model="plan"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">All plans</option>
                    <option v-for="p in plans" :key="p.id" :value="p.code">{{ p.name }}</option>
                </select>
                <select
                    v-model="status"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>

            <!-- Table -->
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Tenant</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Plan</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Users</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Trial / Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="t in tenants.data"
                            :key="t.id"
                            class="hover:bg-gray-50 cursor-pointer"
                            @click="router.get(superAdmin.tenants.show.url(t.id))"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ t.name }}</p>
                                <p class="text-xs text-gray-400">{{ t.slug }}.pos1.ph</p>
                                <p v-if="t.owner" class="text-xs text-gray-400">{{ t.owner.email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', planBadge[t.plan?.code ?? 'free'] ?? 'bg-gray-100 text-gray-600']">
                                    {{ t.plan?.name ?? 'Free' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ t.users_count }}</td>
                            <td class="px-4 py-3">
                                <span :class="['rounded-full px-2.5 py-0.5 text-xs font-medium capitalize', statusColors[t.status] ?? 'bg-gray-100 text-gray-500']">{{ t.status }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-sm">
                                <template v-if="t.trial_ends_at && new Date(t.trial_ends_at) > new Date()">
                                    <span class="text-amber-600 font-medium text-xs">Trial ends {{ formatDate(t.trial_ends_at) }}</span>
                                </template>
                                <template v-else>
                                    {{ formatDate(t.created_at) }}
                                </template>
                            </td>
                        </tr>
                        <tr v-if="tenants.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400">No tenants found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="flex justify-center gap-1" v-if="tenants.links?.length > 3">
                <a
                    v-for="link in tenants.links"
                    :key="link.label"
                    :href="link.url ?? '#'"
                    :class="['px-3 py-1.5 text-sm rounded-lg border transition-colors', link.active ? 'bg-gray-900 text-white border-gray-900' : link.url ? 'border-gray-200 hover:bg-gray-50' : 'border-gray-100 text-gray-300 cursor-default']"
                    v-html="link.label"
                />
            </div>
        </div>
    </AppLayout>
</template>
