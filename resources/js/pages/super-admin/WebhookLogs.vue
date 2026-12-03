<script setup lang="ts">
import { ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { Activity, CheckCircle2, Clock, XCircle } from '@lucide/vue'
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Button } from '@/components/ui/button'
import * as WebhookLogController from '@/actions/App/Http/Controllers/SuperAdmin/WebhookLogController'
import type { PaginatedData } from '@/types'

interface WebhookLogItem {
    id: number
    gateway: string
    gateway_event_id: string | null
    event_type: string
    tenant: { id: number; name: string; slug: string } | null
    status: 'received' | 'processed' | 'failed'
    error: string | null
    processed_at: string | null
    created_at: string
}

const props = defineProps<{
    logs: PaginatedData<WebhookLogItem>
    eventTypes: string[]
    filters: { status?: string; event_type?: string; tenant_id?: string }
}>()

const status    = ref(props.filters.status ?? '')
const eventType = ref(props.filters.event_type ?? '')

watch([status, eventType], () => {
    router.get(WebhookLogController.index.url(), {
        status:     status.value || undefined,
        event_type: eventType.value || undefined,
    }, { preserveScroll: true, replace: true })
})

const statusConfig = {
    received:  { label: 'Received',  icon: Clock,          cls: 'bg-blue-100 text-blue-700' },
    processed: { label: 'Processed', icon: CheckCircle2,    cls: 'bg-green-100 text-green-700' },
    failed:    { label: 'Failed',    icon: XCircle,         cls: 'bg-red-100 text-red-700' },
}

function fmt(dt: string) {
    return new Date(dt).toLocaleString('en-PH', {
        month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit',
    })
}
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Super Admin', href: '/super-admin' }, { title: 'Webhook Logs', href: WebhookLogController.index.url() }]">
        <div class="p-6 space-y-6">
            <div>
                <h1 class="text-2xl font-bold">Webhook Logs</h1>
                <p class="text-muted-foreground text-sm">Incoming PayMongo webhook events and their processing status.</p>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-3">
                <select
                    v-model="status"
                    class="border-input bg-background text-sm rounded-md border px-3 py-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <option value="">All statuses</option>
                    <option value="received">Received</option>
                    <option value="processed">Processed</option>
                    <option value="failed">Failed</option>
                </select>

                <select
                    v-model="eventType"
                    class="border-input bg-background text-sm rounded-md border px-3 py-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                >
                    <option value="">All event types</option>
                    <option v-for="et in eventTypes" :key="et" :value="et">{{ et }}</option>
                </select>
            </div>

            <!-- Table -->
            <div class="rounded-xl border overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="text-left px-4 py-3 font-medium">Event</th>
                            <th class="text-left px-4 py-3 font-medium hidden sm:table-cell">Tenant</th>
                            <th class="text-left px-4 py-3 font-medium">Status</th>
                            <th class="text-left px-4 py-3 font-medium hidden md:table-cell">Received</th>
                            <th class="px-4 py-3" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="logs.data.length === 0">
                            <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">
                                <Activity class="h-8 w-8 mx-auto mb-2 opacity-30" />
                                No webhook events yet
                            </td>
                        </tr>
                        <tr v-for="log in logs.data" :key="log.id" class="border-t hover:bg-muted/30">
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs font-medium">{{ log.event_type }}</p>
                                <p v-if="log.gateway_event_id" class="text-xs text-muted-foreground font-mono truncate max-w-[180px]">{{ log.gateway_event_id }}</p>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <span v-if="log.tenant" class="text-sm">{{ log.tenant.name }}</span>
                                <span v-else class="text-xs text-muted-foreground">—</span>
                            </td>
                            <td class="px-4 py-3">
                                <span :class="['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium', statusConfig[log.status].cls]">
                                    <component :is="statusConfig[log.status].icon" class="h-3 w-3" />
                                    {{ statusConfig[log.status].label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell text-muted-foreground text-xs">
                                {{ fmt(log.created_at) }}
                            </td>
                            <td class="px-4 py-3">
                                <Link :href="WebhookLogController.show.url({ webhookLog: log.id })">
                                    <Button variant="ghost" size="sm" class="h-7 text-xs">View</Button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="logs.last_page > 1" class="flex items-center gap-2">
                <Link
                    v-for="link in logs.links"
                    :key="link.label"
                    :href="link.url ?? '#'"
                    :class="[
                        'inline-flex items-center justify-center rounded-md px-3 py-1 text-sm border transition-colors',
                        link.active ? 'bg-primary text-primary-foreground border-primary' : 'hover:bg-muted border-transparent',
                        !link.url ? 'pointer-events-none opacity-40' : '',
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </AppLayout>
</template>
