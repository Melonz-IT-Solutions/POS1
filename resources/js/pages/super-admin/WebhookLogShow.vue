<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, CheckCircle2, Clock, XCircle } from '@lucide/vue'
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Button } from '@/components/ui/button'
import * as WebhookLogController from '@/actions/App/Http/Controllers/SuperAdmin/WebhookLogController'

interface WebhookLog {
    id: number
    gateway: string
    gateway_event_id: string | null
    event_type: string
    tenant: { id: number; name: string; slug: string } | null
    status: 'received' | 'processed' | 'failed'
    error: string | null
    payload: Record<string, unknown>
    processed_at: string | null
    created_at: string
    updated_at: string
}

const props = defineProps<{ log: WebhookLog }>()

const statusConfig = {
    received:  { label: 'Received',  icon: Clock,          cls: 'bg-blue-100 text-blue-700' },
    processed: { label: 'Processed', icon: CheckCircle2,    cls: 'bg-green-100 text-green-700' },
    failed:    { label: 'Failed',    icon: XCircle,         cls: 'bg-red-100 text-red-700' },
}

function fmt(dt: string | null) {
    if (!dt) return '—'
    return new Date(dt).toLocaleString('en-PH', {
        dateStyle: 'medium', timeStyle: 'medium',
    })
}
</script>

<template>
    <AppLayout :breadcrumbs="[
        { title: 'Super Admin', href: '/super-admin' },
        { title: 'Webhook Logs', href: WebhookLogController.index.url() },
        { title: `#${log.id}`, href: WebhookLogController.show.url({ webhookLog: log.id }) },
    ]">
        <div class="p-6 space-y-6 max-w-4xl">
            <div class="flex items-center gap-3">
                <Link :href="WebhookLogController.index.url()">
                    <Button variant="outline" size="sm">
                        <ArrowLeft class="h-4 w-4 mr-1" /> Back
                    </Button>
                </Link>
                <h1 class="text-xl font-bold">Webhook Event #{{ log.id }}</h1>
                <span :class="['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium', statusConfig[log.status].cls]">
                    <component :is="statusConfig[log.status].icon" class="h-3 w-3" />
                    {{ statusConfig[log.status].label }}
                </span>
            </div>

            <!-- Meta -->
            <div class="rounded-xl border p-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-muted-foreground">Event Type</p>
                    <p class="font-mono text-sm font-medium mt-0.5">{{ log.event_type }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Gateway</p>
                    <p class="font-mono text-sm capitalize mt-0.5">{{ log.gateway }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Gateway Event ID</p>
                    <p class="font-mono text-xs mt-0.5 break-all">{{ log.gateway_event_id ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Tenant</p>
                    <p class="text-sm mt-0.5">{{ log.tenant ? `${log.tenant.name} (${log.tenant.slug})` : '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Received At</p>
                    <p class="text-sm mt-0.5">{{ fmt(log.created_at) }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">Processed At</p>
                    <p class="text-sm mt-0.5">{{ fmt(log.processed_at) }}</p>
                </div>
            </div>

            <!-- Error -->
            <div v-if="log.error" class="rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="text-xs font-medium text-red-700 mb-1">Error</p>
                <pre class="text-xs text-red-800 whitespace-pre-wrap break-all">{{ log.error }}</pre>
            </div>

            <!-- Raw Payload -->
            <div>
                <h2 class="font-semibold text-sm mb-2">Raw Payload</h2>
                <div class="rounded-xl border bg-muted/30 p-4 overflow-x-auto">
                    <pre class="text-xs font-mono whitespace-pre-wrap break-all">{{ JSON.stringify(log.payload, null, 2) }}</pre>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
