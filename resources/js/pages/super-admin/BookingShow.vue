<script setup lang="ts">
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import {
    ArrowLeft,
    CalendarCheck,
    CalendarX,
    Clock,
    ExternalLink,
    Mail,
    RefreshCw,
    User,
} from '@lucide/vue'
import superAdmin from '@/routes/super-admin'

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
    cancel_url: string | null
    reschedule_url: string | null
    raw_payload: Record<string, any> | null
    created_at: string
    updated_at: string
}

const props = defineProps<{ booking: Booking }>()

const statusColors: Record<string, string> = {
    scheduled: 'bg-blue-100 text-blue-700',
    canceled:  'bg-red-100 text-red-700',
    completed: 'bg-green-100 text-green-700',
    no_show:   'bg-gray-100 text-gray-500',
}

const statusIcons: Record<string, any> = {
    scheduled: CalendarCheck,
    canceled:  CalendarX,
    completed: CalendarCheck,
    no_show:   Clock,
}

function formatDateTime(d: string) {
    return new Date(d).toLocaleDateString('en-PH', {
        weekday: 'long', month: 'long', day: 'numeric', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    })
}

function formatDate(d: string) {
    return new Date(d).toLocaleDateString('en-PH', {
        month: 'short', day: 'numeric', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    })
}

/** Extract the UUID from a Calendly URI like .../scheduled_events/abc-123 */
function calendlyEventId(uri: string): string {
    return uri.split('/').pop() ?? uri
}
</script>

<template>
    <AppLayout>
        <Head :title="`Booking — ${booking.invitee_name}`" />

        <div class="max-w-3xl px-4 py-8 space-y-6">
            <!-- Back -->
            <button
                type="button"
                class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700"
                @click="router.get(superAdmin.bookings.index.url())"
            >
                <ArrowLeft class="h-4 w-4" />
                Back to Bookings
            </button>

            <!-- Header card -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b bg-gray-50 px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 text-indigo-700 font-semibold text-lg">
                            {{ booking.invitee_name.charAt(0).toUpperCase() }}
                        </div>
                        <div>
                            <h1 class="text-lg font-semibold text-gray-900">{{ booking.invitee_name }}</h1>
                            <p class="text-sm text-gray-500">{{ booking.invitee_email }}</p>
                        </div>
                    </div>
                    <span
                        :class="['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium capitalize', statusColors[booking.status] ?? 'bg-gray-100 text-gray-500']"
                    >
                        <component :is="statusIcons[booking.status]" class="h-4 w-4" />
                        {{ booking.status.replace('_', ' ') }}
                    </span>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <!-- Invitee details -->
                    <div class="space-y-4">
                        <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-400">Invitee</h2>
                        <div class="flex items-start gap-3">
                            <User class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" />
                            <div>
                                <p class="text-sm font-medium text-gray-700">{{ booking.invitee_name }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Mail class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" />
                            <div>
                                <a
                                    :href="`mailto:${booking.invitee_email}`"
                                    class="text-sm text-indigo-600 hover:underline"
                                >
                                    {{ booking.invitee_email }}
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Event details -->
                    <div class="space-y-4">
                        <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-400">Event</h2>
                        <div>
                            <p class="text-xs text-gray-400">Type</p>
                            <p class="mt-0.5 text-sm font-medium text-gray-700">{{ booking.event_type_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400">Scheduled for</p>
                            <p class="mt-0.5 text-sm font-medium text-gray-700">{{ formatDateTime(booking.starts_at) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400">Ends at</p>
                            <p class="mt-0.5 text-sm text-gray-600">{{ formatDate(booking.ends_at) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Actions (reschedule / cancel links from Calendly) -->
                <div
                    v-if="booking.reschedule_url || booking.cancel_url"
                    class="border-t bg-gray-50 px-6 py-4 flex flex-wrap gap-3"
                >
                    <a
                        v-if="booking.reschedule_url"
                        :href="booking.reschedule_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-lg border border-indigo-300 bg-white px-4 py-2 text-sm font-medium text-indigo-600 hover:bg-indigo-50 transition-colors"
                    >
                        <RefreshCw class="h-4 w-4" />
                        Reschedule
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                    <a
                        v-if="booking.cancel_url"
                        :href="booking.cancel_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 transition-colors"
                    >
                        <CalendarX class="h-4 w-4" />
                        Cancel Booking
                        <ExternalLink class="h-3.5 w-3.5" />
                    </a>
                </div>
            </div>

            <!-- Calendly links -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm p-6 space-y-4">
                <h2 class="text-sm font-semibold text-gray-700">Calendly References</h2>
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Event URI</p>
                        <div class="flex items-center gap-2">
                            <code class="break-all rounded bg-gray-100 px-2 py-1 text-xs text-gray-600 flex-1">{{ booking.calendly_event_uri }}</code>
                            <a
                                :href="`https://calendly.com/event_types/${calendlyEventId(booking.calendly_event_uri)}`"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="shrink-0 text-indigo-600 hover:text-indigo-700"
                            >
                                <ExternalLink class="h-4 w-4" />
                            </a>
                        </div>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 mb-0.5">Invitee URI</p>
                        <code class="break-all rounded bg-gray-100 px-2 py-1 text-xs text-gray-600 block">{{ booking.calendly_invitee_uri }}</code>
                    </div>
                </div>
            </div>

            <!-- Meta -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-sm p-6">
                <h2 class="mb-4 text-sm font-semibold text-gray-700">Record Info</h2>
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-gray-400">Database ID</dt>
                        <dd class="mt-0.5 font-medium text-gray-700">#{{ booking.id }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Status</dt>
                        <dd class="mt-0.5">
                            <span :class="['inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize', statusColors[booking.status] ?? 'bg-gray-100 text-gray-500']">
                                {{ booking.status.replace('_', ' ') }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Created</dt>
                        <dd class="mt-0.5 text-gray-600">{{ formatDate(booking.created_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-400">Last Updated</dt>
                        <dd class="mt-0.5 text-gray-600">{{ formatDate(booking.updated_at) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </AppLayout>
</template>
