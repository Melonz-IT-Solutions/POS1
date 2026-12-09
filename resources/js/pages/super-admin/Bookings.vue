<script setup lang="ts">
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import superAdmin from '@/routes/super-admin'
import { CalendarCheck, RefreshCw, Search, X } from '@lucide/vue'

interface Booking {
    id: number
    invitee_name: string
    invitee_email: string
    event_type_name: string
    starts_at: string
    ends_at: string
    status: 'scheduled' | 'canceled' | 'completed' | 'no_show'
    calendly_event_uri: string
    calendly_invitee_uri: string
    created_at: string
}

const props = defineProps<{
    bookings: { data: Booking[]; links: any[]; meta: any }
    filters: { search?: string; status?: string; from?: string; to?: string }
    statuses: string[]
}>()

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? '')
const from   = ref(props.filters.from ?? '')
const to     = ref(props.filters.to ?? '')

let timer: ReturnType<typeof setTimeout>
watch([search, status, from, to], () => {
    clearTimeout(timer)
    timer = setTimeout(() => {
        router.get(superAdmin.bookings.index.url(), {
            search: search.value || undefined,
            status: status.value || undefined,
            from:   from.value  || undefined,
            to:     to.value    || undefined,
        }, { preserveState: true, replace: true })
    }, 350)
})

function clearFilters() {
    search.value = ''
    status.value = ''
    from.value   = ''
    to.value     = ''
}

const syncForm = useForm({ days: 30 })
function runSync() {
    syncForm.post(superAdmin.bookings.sync.url(), {
        preserveScroll: true,
    })
}

const statusColors: Record<string, string> = {
    scheduled: 'bg-blue-100 text-blue-700',
    canceled:  'bg-red-100 text-red-700',
    completed: 'bg-green-100 text-green-700',
    no_show:   'bg-gray-100 text-gray-500',
}

function formatDate(d: string) {
    return new Date(d).toLocaleDateString('en-PH', {
        month: 'short', day: 'numeric', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    })
}

function formatDateOnly(d: string) {
    return new Date(d).toLocaleDateString('en-PH', {
        month: 'short', day: 'numeric', year: 'numeric',
    })
}

const hasFilters = () => search.value || status.value || from.value || to.value
</script>

<template>
    <AppLayout>
        <Head title="Super Admin — Bookings" />

        <div class="max-w-7xl px-4 py-8 space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-100">
                        <CalendarCheck class="h-5 w-5 text-indigo-600" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">Bookings</h1>
                        <p class="text-sm text-gray-500">Free trial bookings via Calendly</p>
                    </div>
                </div>

                <!-- Sync -->
                <div class="flex items-center gap-2">
                    <select
                        v-model="syncForm.days"
                        class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option :value="7">Last 7 days</option>
                        <option :value="30">Last 30 days</option>
                        <option :value="90">Last 90 days</option>
                        <option :value="365">Last 365 days</option>
                    </select>
                    <button
                        type="button"
                        :disabled="syncForm.processing"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-60 transition-colors"
                        @click="runSync"
                    >
                        <RefreshCw class="h-4 w-4" :class="syncForm.processing ? 'animate-spin' : ''" />
                        {{ syncForm.processing ? 'Syncing…' : 'Sync from Calendly' }}
                    </button>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div
                    v-for="s in statuses"
                    :key="s"
                    class="rounded-xl border border-gray-200 bg-white px-4 py-3"
                >
                    <p class="text-xs text-gray-500 capitalize">{{ s.replace('_', ' ') }}</p>
                    <p class="mt-1 text-xl font-bold text-gray-900">
                        {{ bookings.data.filter(b => b.status === s).length }}
                        <span class="text-xs font-normal text-gray-400">/ page</span>
                    </p>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-3 items-center">
                <div class="relative">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search name or email…"
                        class="rounded-lg border border-gray-300 pl-9 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56"
                    />
                </div>

                <select
                    v-model="status"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    <option value="">All statuses</option>
                    <option v-for="s in statuses" :key="s" :value="s" class="capitalize">
                        {{ s.replace('_', ' ') }}
                    </option>
                </select>

                <input
                    v-model="from"
                    type="date"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    title="From date"
                />
                <input
                    v-model="to"
                    type="date"
                    class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    title="To date"
                />

                <button
                    v-if="hasFilters()"
                    type="button"
                    class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700"
                    @click="clearFilters"
                >
                    <X class="h-4 w-4" /> Clear
                </button>

                <span class="ml-auto text-sm text-gray-500">
                    {{ bookings.meta?.total ?? bookings.data.length }} total
                </span>
            </div>

            <!-- Table -->
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Invitee</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Event Type</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Scheduled For</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Booked At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="b in bookings.data"
                            :key="b.id"
                            class="hover:bg-gray-50 cursor-pointer"
                            @click="router.get(superAdmin.bookings.show.url(b.id))"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ b.invitee_name }}</p>
                                <p class="text-xs text-gray-400">{{ b.invitee_email }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ b.event_type_name }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ formatDate(b.starts_at) }}</td>
                            <td class="px-4 py-3">
                                <span
                                    :class="['inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize', statusColors[b.status] ?? 'bg-gray-100 text-gray-500']"
                                >
                                    {{ b.status.replace('_', ' ') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ formatDateOnly(b.created_at) }}</td>
                        </tr>
                        <tr v-if="bookings.data.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-gray-400">
                                No bookings found.
                                <span v-if="hasFilters()" class="ml-1">Try clearing the filters.</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="bookings.links?.length > 3" class="flex justify-center gap-1">
                <a
                    v-for="link in bookings.links"
                    :key="link.label"
                    :href="link.url ?? '#'"
                    :class="[
                        'px-3 py-1.5 text-sm rounded-lg border transition-colors',
                        link.active
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : link.url
                                ? 'border-gray-200 hover:bg-gray-50'
                                : 'border-gray-100 text-gray-300 cursor-default',
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </AppLayout>
</template>
