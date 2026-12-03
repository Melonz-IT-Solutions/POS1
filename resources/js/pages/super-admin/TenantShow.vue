<script setup lang="ts">
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { ChevronLeft, UserCog, CalendarPlus, Gift, StickyNote, Trash2, X } from '@lucide/vue'
import * as TenantController from '@/actions/App/Http/Controllers/SuperAdmin/TenantController'
import * as ImpersonateController from '@/actions/App/Http/Controllers/SuperAdmin/ImpersonateController'

interface Plan { id: number; code: string; name: string }
interface Domain { id: number; domain: string; type: string; is_primary: boolean; is_verified: boolean; ssl_status: string }
interface Subscription { id: number; status: string; interval: string; current_period_start: string | null; current_period_end: string | null; plan: Plan }
interface Invoice { id: number; number: string; status: string; amount_due: number; amount_paid: number; paid_at: string | null }
interface TenantNote { id: number; body: string; created_at: string; platform_admin: { id: number; name: string } | null }
interface TenantDetail {
    id: number; name: string; slug: string; status: string
    plan: Plan | null
    owner: { name: string; email: string } | null
    domains: Domain[]
    created_at: string; trial_ends_at: string | null
    active_subscription: Subscription | null
}

const props = defineProps<{
    tenant: TenantDetail
    subscriptions: Subscription[]
    invoices: Invoice[]
    notes: TenantNote[]
    plans: Plan[]
    usage: { users: number; user_limit: number | null; products: number; product_limit: number | null }
}>()

// ── Forms ────────────────────────────────────────────────────────────────────

const changePlanForm = useForm({ plan_id: props.tenant.plan?.id ?? '', reason: '' })
const toggleStatusForm = useForm({ reason: '' })
const extendTrialForm = useForm({ days: 7, reason: '' })
const compMonthsForm = useForm({ months: 1, reason: '' })
const noteForm = useForm({ body: '' })
const impersonateForm = useForm({ reason: '' })

// ── Modal state ──────────────────────────────────────────────────────────────

import { ref } from 'vue'
const showChangePlanModal    = ref(false)
const showToggleModal        = ref(false)
const showExtendTrialModal   = ref(false)
const showCompMonthsModal    = ref(false)
const showImpersonateModal   = ref(false)

// ── Actions ──────────────────────────────────────────────────────────────────

function submitChangePlan() {
    changePlanForm.post(TenantController.changePlan.url(props.tenant.id), {
        onSuccess: () => { showChangePlanModal.value = false; changePlanForm.reset('reason') },
    })
}

function submitToggleStatus() {
    toggleStatusForm.post(TenantController.toggleStatus.url(props.tenant.id), {
        onSuccess: () => { showToggleModal.value = false; toggleStatusForm.reset() },
    })
}

function submitExtendTrial() {
    extendTrialForm.post(TenantController.extendTrial.url(props.tenant.id), {
        onSuccess: () => { showExtendTrialModal.value = false; extendTrialForm.reset() },
    })
}

function submitCompMonths() {
    compMonthsForm.post(TenantController.compMonths.url(props.tenant.id), {
        onSuccess: () => { showCompMonthsModal.value = false; compMonthsForm.reset() },
    })
}

function submitImpersonate() {
    impersonateForm.post(ImpersonateController.start.url(props.tenant.id), {
        onSuccess: () => { showImpersonateModal.value = false; impersonateForm.reset() },
    })
}

function addNote() {
    noteForm.post(TenantController.addNote.url(props.tenant.id), {
        onSuccess: () => noteForm.reset(),
    })
}

function deleteNote(noteId: number) {
    if (!confirm('Delete this note?')) return
    router.delete(TenantController.deleteNote.url({ tenant: props.tenant.id, note: noteId }))
}

// ── Helpers ──────────────────────────────────────────────────────────────────

function peso(cents: number) {
    return '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 0 })
}

function formatDate(d: string | null) {
    if (!d) return '—'
    return new Date(d).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })
}

function timeAgo(d: string) {
    const diff = Date.now() - new Date(d).getTime()
    const mins = Math.floor(diff / 60000)
    if (mins < 60) return `${mins}m ago`
    const hrs = Math.floor(mins / 60)
    if (hrs < 24) return `${hrs}h ago`
    return `${Math.floor(hrs / 24)}d ago`
}

const statusColors: Record<string, string> = {
    active:   'bg-green-100 text-green-700',
    past_due: 'bg-red-100 text-red-700',
    canceled: 'bg-gray-100 text-gray-500',
    expired:  'bg-red-100 text-red-700',
    pending:  'bg-yellow-100 text-yellow-700',
    suspended:'bg-red-100 text-red-700',
}
</script>

<template>
    <AppLayout>
        <Head :title="`Super Admin — ${tenant.name}`" />

        <div class="max-w-4xl px-4 py-8 space-y-7">

            <!-- Back + header -->
            <div>
                <a :href="TenantController.index.url()" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-900 mb-3">
                    <ChevronLeft class="h-4 w-4" /> All Tenants
                </a>
                <div class="flex items-start justify-between gap-4 flex-wrap">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">{{ tenant.name }}</h1>
                        <p class="text-sm text-gray-500">{{ tenant.slug }}.pos1.ph · joined {{ formatDate(tenant.created_at) }}</p>
                        <p v-if="tenant.owner" class="text-sm text-gray-400">{{ tenant.owner.name }} &lt;{{ tenant.owner.email }}&gt;</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span :class="['rounded-full px-3 py-1 text-sm font-medium capitalize', statusColors[tenant.status] ?? 'bg-gray-100 text-gray-500']">{{ tenant.status }}</span>
                        <button
                            v-if="tenant.status === 'active' && tenant.owner"
                            @click="showImpersonateModal = true"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800 hover:bg-amber-100 transition-colors"
                        >
                            <UserCog class="h-4 w-4" />
                            Impersonate
                        </button>
                    </div>
                </div>
            </div>

            <!-- Usage cards -->
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm text-center">
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Products</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ usage.products }}</p>
                    <p class="text-xs text-gray-400">of {{ usage.product_limit ?? '∞' }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm text-center">
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Users</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ usage.users }}</p>
                    <p class="text-xs text-gray-400">of {{ usage.user_limit ?? '∞' }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm text-center">
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Current Plan</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 capitalize">{{ tenant.plan?.name ?? 'Free' }}</p>
                    <p class="text-xs text-gray-400">{{ tenant.trial_ends_at ? 'Trial until ' + formatDate(tenant.trial_ends_at) : '' }}</p>
                </div>
            </div>

            <!-- Action buttons -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <button
                    @click="showChangePlanModal = true"
                    class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm text-left"
                >
                    Change Plan
                </button>
                <button
                    @click="showToggleModal = true"
                    :class="['rounded-lg px-4 py-3 text-sm font-medium shadow-sm text-left', tenant.status === 'active' ? 'border border-red-200 bg-red-50 text-red-700 hover:bg-red-100' : 'border border-green-200 bg-green-50 text-green-700 hover:bg-green-100']"
                >
                    {{ tenant.status === 'active' ? 'Suspend Tenant' : 'Reactivate Tenant' }}
                </button>
                <button
                    @click="showExtendTrialModal = true"
                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm font-medium text-indigo-700 hover:bg-indigo-100 shadow-sm text-left inline-flex items-center gap-2"
                >
                    <CalendarPlus class="h-4 w-4" /> Extend Trial
                </button>
                <button
                    @click="showCompMonthsModal = true"
                    class="rounded-lg border border-purple-200 bg-purple-50 px-4 py-3 text-sm font-medium text-purple-700 hover:bg-purple-100 shadow-sm text-left inline-flex items-center gap-2"
                >
                    <Gift class="h-4 w-4" /> Comp Months
                </button>
            </div>

            <!-- Subscriptions -->
            <div>
                <h2 class="font-medium text-gray-800 mb-3">Subscription history</h2>
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Plan</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Interval</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Status</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Period end</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="s in subscriptions" :key="s.id">
                                <td class="px-4 py-3 text-gray-700">{{ s.plan.name }}</td>
                                <td class="px-4 py-3 text-gray-500 capitalize">{{ s.interval }}</td>
                                <td class="px-4 py-3">
                                    <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusColors[s.status] ?? 'bg-gray-100 text-gray-500']">{{ s.status }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-500">{{ formatDate(s.current_period_end) }}</td>
                            </tr>
                            <tr v-if="subscriptions.length === 0">
                                <td colspan="4" class="px-4 py-6 text-center text-gray-400">No subscriptions.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Invoices -->
            <div>
                <h2 class="font-medium text-gray-800 mb-3">Invoices</h2>
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Number</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Amount</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Status</th>
                                <th class="px-4 py-2.5 text-left font-medium text-gray-500">Paid</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-for="inv in invoices" :key="inv.id">
                                <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ inv.number }}</td>
                                <td class="px-4 py-3 font-medium text-gray-800">{{ peso(inv.amount_paid || inv.amount_due) }}</td>
                                <td class="px-4 py-3">
                                    <span :class="['rounded-full px-2 py-0.5 text-xs font-medium capitalize', statusColors[inv.status] ?? 'bg-gray-100 text-gray-500']">{{ inv.status }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-500">{{ formatDate(inv.paid_at) }}</td>
                            </tr>
                            <tr v-if="invoices.length === 0">
                                <td colspan="4" class="px-4 py-6 text-center text-gray-400">No invoices.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Domains -->
            <div>
                <h2 class="font-medium text-gray-800 mb-3">Domains</h2>
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
                    <div v-for="d in tenant.domains" :key="d.id" class="flex items-center justify-between px-4 py-3 border-b border-gray-50 last:border-0">
                        <div>
                            <span class="font-mono text-sm text-gray-800">{{ d.domain }}</span>
                            <span v-if="d.is_primary" class="ml-2 rounded-full bg-blue-100 px-2 text-xs text-blue-700">primary</span>
                            <span class="ml-1 rounded-full bg-gray-100 px-2 text-xs text-gray-500">{{ d.type }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span :class="[d.is_verified ? 'text-green-600' : 'text-amber-600']">{{ d.is_verified ? 'verified' : 'pending' }}</span>
                            <span class="text-gray-400">SSL: {{ d.ssl_status }}</span>
                        </div>
                    </div>
                    <div v-if="tenant.domains.length === 0" class="px-4 py-6 text-center text-gray-400 text-sm">No domains.</div>
                </div>
            </div>

            <!-- Internal Notes -->
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <StickyNote class="h-4 w-4 text-gray-400" />
                    <h2 class="font-medium text-gray-800">Internal Notes</h2>
                    <span class="text-xs text-gray-400">(visible to platform admins only)</span>
                </div>

                <!-- Add note form -->
                <form @submit.prevent="addNote" class="mb-4 flex gap-2">
                    <textarea
                        v-model="noteForm.body"
                        rows="2"
                        placeholder="Add a note..."
                        class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
                    />
                    <button
                        type="submit"
                        :disabled="noteForm.processing || !noteForm.body.trim()"
                        class="self-end rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                    >Add</button>
                </form>
                <p v-if="noteForm.errors.body" class="text-red-500 text-xs mb-2">{{ noteForm.errors.body }}</p>

                <!-- Notes list -->
                <div v-if="notes.length > 0" class="space-y-2">
                    <div
                        v-for="note in notes"
                        :key="note.id"
                        class="rounded-lg border border-gray-200 bg-amber-50/40 px-4 py-3 flex gap-3"
                    >
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-800 whitespace-pre-wrap">{{ note.body }}</p>
                            <p class="mt-1 text-xs text-gray-400">{{ note.platform_admin?.name ?? 'Platform' }} · {{ timeAgo(note.created_at) }}</p>
                        </div>
                        <button @click="deleteNote(note.id)" class="text-gray-300 hover:text-red-500 transition-colors flex-shrink-0 mt-0.5">
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
                <p v-else class="text-sm text-gray-400 py-2">No notes yet.</p>
            </div>

        </div>

        <!-- ── Change Plan Modal ──────────────────────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showChangePlanModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-white shadow-xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Change Plan</h3>
                        <button @click="showChangePlanModal = false"><X class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">New Plan</label>
                            <select
                                v-model="changePlanForm.plan_id"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                                <option v-for="p in plans" :key="p.id" :value="p.id">{{ p.name }}</option>
                            </select>
                            <p v-if="changePlanForm.errors.plan_id" class="text-red-500 text-xs mt-1">{{ changePlanForm.errors.plan_id }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Reason <span class="text-red-500">*</span></label>
                            <textarea
                                v-model="changePlanForm.reason"
                                rows="3"
                                placeholder="Why is the plan being changed?"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
                            />
                            <p v-if="changePlanForm.errors.reason" class="text-red-500 text-xs mt-1">{{ changePlanForm.errors.reason }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="showChangePlanModal = false" class="rounded-lg border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                        <button
                            @click="submitChangePlan"
                            :disabled="changePlanForm.processing"
                            class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                        >Apply Change</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- ── Toggle Status Modal ───────────────────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showToggleModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-white shadow-xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">
                            {{ tenant.status === 'active' ? 'Suspend Tenant' : 'Reactivate Tenant' }}
                        </h3>
                        <button @click="showToggleModal = false"><X class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <p class="text-sm text-gray-600">
                        {{ tenant.status === 'active'
                            ? 'This will immediately block all access for this tenant.'
                            : 'This will restore access for this tenant.' }}
                    </p>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Reason <span class="text-red-500">*</span></label>
                        <textarea
                            v-model="toggleStatusForm.reason"
                            rows="3"
                            :placeholder="tenant.status === 'active' ? 'Why is this tenant being suspended?' : 'Why is this tenant being reactivated?'"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
                        />
                        <p v-if="toggleStatusForm.errors.reason" class="text-red-500 text-xs mt-1">{{ toggleStatusForm.errors.reason }}</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="showToggleModal = false" class="rounded-lg border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                        <button
                            @click="submitToggleStatus"
                            :disabled="toggleStatusForm.processing"
                            :class="['rounded-lg px-4 py-2 text-sm font-medium text-white disabled:opacity-50', tenant.status === 'active' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700']"
                        >
                            {{ tenant.status === 'active' ? 'Suspend' : 'Reactivate' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- ── Extend Trial Modal ────────────────────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showExtendTrialModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-white shadow-xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Extend Trial</h3>
                        <button @click="showExtendTrialModal = false"><X class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <p v-if="tenant.trial_ends_at" class="text-sm text-gray-500">
                        Current trial ends: <strong>{{ formatDate(tenant.trial_ends_at) }}</strong>
                    </p>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Days to add <span class="text-red-500">*</span></label>
                            <input
                                v-model.number="extendTrialForm.days"
                                type="number"
                                min="1"
                                max="365"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <p v-if="extendTrialForm.errors.days" class="text-red-500 text-xs mt-1">{{ extendTrialForm.errors.days }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Reason <span class="text-red-500">*</span></label>
                            <textarea
                                v-model="extendTrialForm.reason"
                                rows="3"
                                placeholder="Why is the trial being extended?"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
                            />
                            <p v-if="extendTrialForm.errors.reason" class="text-red-500 text-xs mt-1">{{ extendTrialForm.errors.reason }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="showExtendTrialModal = false" class="rounded-lg border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                        <button
                            @click="submitExtendTrial"
                            :disabled="extendTrialForm.processing"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >Extend Trial</button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- ── Impersonate Modal ────────────────────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showImpersonateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-white shadow-xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Impersonate Tenant</h3>
                        <button @click="showImpersonateModal = false"><X class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800 space-y-1">
                        <p>You will be logged in as <strong>{{ tenant.owner?.name }}</strong> ({{ tenant.name }}).</p>
                        <p>Session auto-expires after <strong>60 minutes</strong>. Billing changes are blocked.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Reason <span class="text-red-500">*</span></label>
                        <textarea
                            v-model="impersonateForm.reason"
                            rows="3"
                            placeholder="Why are you impersonating this tenant?"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500 resize-none"
                        />
                        <p v-if="impersonateForm.errors.reason" class="text-red-500 text-xs mt-1">{{ impersonateForm.errors.reason }}</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="showImpersonateModal = false" class="rounded-lg border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                        <button
                            @click="submitImpersonate"
                            :disabled="impersonateForm.processing"
                            class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50 inline-flex items-center gap-1.5"
                        >
                            <UserCog class="h-4 w-4" />
                            Start Impersonation
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- ── Comp Months Modal ─────────────────────────────────────────────── -->
        <Teleport to="body">
            <div v-if="showCompMonthsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-xl bg-white shadow-xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Comp Months</h3>
                        <button @click="showCompMonthsModal = false"><X class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <p class="text-sm text-gray-500">
                        Extends the active subscription's billing period (or trial if no active subscription).
                    </p>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Months to add <span class="text-red-500">*</span></label>
                            <input
                                v-model.number="compMonthsForm.months"
                                type="number"
                                min="1"
                                max="24"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            />
                            <p v-if="compMonthsForm.errors.months" class="text-red-500 text-xs mt-1">{{ compMonthsForm.errors.months }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Reason <span class="text-red-500">*</span></label>
                            <textarea
                                v-model="compMonthsForm.reason"
                                rows="3"
                                placeholder="Why are comp months being applied?"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
                            />
                            <p v-if="compMonthsForm.errors.reason" class="text-red-500 text-xs mt-1">{{ compMonthsForm.errors.reason }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button @click="showCompMonthsModal = false" class="rounded-lg border px-4 py-2 text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                        <button
                            @click="submitCompMonths"
                            :disabled="compMonthsForm.processing"
                            class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-medium text-white hover:bg-purple-700 disabled:opacity-50"
                        >Apply Comp</button>
                    </div>
                </div>
            </div>
        </Teleport>

    </AppLayout>
</template>
