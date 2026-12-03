<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import domains from '@/routes/admin/domains'

interface Domain {
    id: number
    domain: string
    type: 'subdomain' | 'custom'
    is_primary: boolean
    is_verified: boolean
    verified_at: string | null
    ssl_status: 'none' | 'pending' | 'active' | 'failed'
    verification_checked_at: string | null
    txt_record_host: string | null
    txt_record_value: string | null
}

const props = defineProps<{
    domains: Domain[]
    base_domain: string
}>()

const addForm = useForm({ domain: '' })
const showAdd = ref(false)
const copiedId = ref<number | null>(null)

function addDomain() {
    addForm.post(domains.store.url(), {
        onSuccess: () => { addForm.reset(); showAdd.value = false },
    })
}

function verify(domain: Domain) {
    router.post(domains.verify.url(domain.id))
}

function setPrimary(domain: Domain) {
    router.post(domains.setPrimary.url(domain.id))
}

function remove(domain: Domain) {
    if (confirm(`Remove "${domain.domain}"? This cannot be undone.`)) {
        router.delete(domains.destroy.url(domain.id))
    }
}

function copyToClipboard(text: string, id: number) {
    navigator.clipboard.writeText(text).then(() => {
        copiedId.value = id
        setTimeout(() => { copiedId.value = null }, 2000)
    })
}

function sslBadgeClass(status: string) {
    return {
        'none':    'bg-gray-100 text-gray-600',
        'pending': 'bg-yellow-100 text-yellow-700',
        'active':  'bg-green-100 text-green-700',
        'failed':  'bg-red-100 text-red-700',
    }[status] ?? 'bg-gray-100 text-gray-600'
}
</script>

<template>
    <AppLayout>
        <Head title="Custom Domains" />

        <div class="max-w-3xl mx-auto px-4 py-8 space-y-6">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Custom Domains</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Point your own domain to your POS store alongside your
                        <code class="font-mono bg-gray-100 px-1 rounded">*.{{ base_domain }}</code> subdomain.
                    </p>
                </div>
                <button
                    @click="showAdd = !showAdd"
                    class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 transition-colors"
                >
                    <span>+ Add Domain</span>
                </button>
            </div>

            <!-- Add domain form -->
            <div v-if="showAdd" class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm space-y-4">
                <h2 class="font-medium text-gray-800">Add a custom domain</h2>
                <form @submit.prevent="addDomain" class="flex gap-3">
                    <input
                        v-model="addForm.domain"
                        type="text"
                        placeholder="pos.mystore.com"
                        class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                    <button
                        type="submit"
                        :disabled="addForm.processing"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                    >Add</button>
                </form>
                <p v-if="addForm.errors.domain" class="text-sm text-red-600">{{ addForm.errors.domain }}</p>
                <div class="rounded-lg bg-blue-50 border border-blue-200 p-3 text-sm text-blue-800">
                    <strong>How it works:</strong> After adding your domain, we'll give you a DNS TXT record to add.
                    Once verified, point your domain's <code>A</code> or <code>CNAME</code> record to our server and SSL will be provisioned automatically.
                </div>
            </div>

            <!-- Domain list -->
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm divide-y divide-gray-100">
                <div
                    v-for="domain in domains"
                    :key="domain.id"
                    class="p-4 space-y-3"
                >
                    <!-- Domain header row -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-sm font-medium text-gray-900 truncate">
                                    {{ domain.domain }}
                                </span>
                                <span
                                    v-if="domain.is_primary"
                                    class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700"
                                >Primary</span>
                                <span
                                    v-if="domain.type === 'subdomain'"
                                    class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500"
                                >Platform subdomain</span>
                            </div>
                            <div class="mt-1 flex items-center gap-3 text-xs text-gray-500">
                                <span v-if="domain.is_verified" class="flex items-center gap-1 text-green-600">
                                    <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    Verified {{ domain.verified_at ? new Date(domain.verified_at).toLocaleDateString() : '' }}
                                </span>
                                <span v-else class="text-amber-600 flex items-center gap-1">
                                    <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    Pending verification
                                </span>
                                <span v-if="domain.type === 'custom'" :class="['rounded-full px-2 py-0.5', sslBadgeClass(domain.ssl_status)]">
                                    SSL: {{ domain.ssl_status }}
                                </span>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                v-if="domain.type === 'custom' && !domain.is_verified"
                                @click="verify(domain)"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                            >Verify DNS</button>

                            <button
                                v-if="domain.is_verified && !domain.is_primary"
                                @click="setPrimary(domain)"
                                class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50"
                            >Set Primary</button>

                            <button
                                v-if="domain.type === 'custom' && !domain.is_primary"
                                @click="remove(domain)"
                                class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
                            >Remove</button>
                        </div>
                    </div>

                    <!-- DNS verification instructions -->
                    <div
                        v-if="domain.type === 'custom' && !domain.is_verified && domain.txt_record_host"
                        class="rounded-lg bg-amber-50 border border-amber-200 p-3 space-y-2 text-sm"
                    >
                        <p class="font-medium text-amber-800">Add this DNS TXT record to verify ownership:</p>
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="w-12 text-xs font-semibold text-gray-500 uppercase">Host</span>
                                <code class="flex-1 rounded bg-white border border-amber-200 px-2 py-1 text-xs font-mono text-gray-800 select-all">
                                    {{ domain.txt_record_host }}
                                </code>
                                <button
                                    @click="copyToClipboard(domain.txt_record_host!, domain.id * 10)"
                                    class="text-xs text-amber-700 hover:text-amber-900"
                                >{{ copiedId === domain.id * 10 ? 'Copied!' : 'Copy' }}</button>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-12 text-xs font-semibold text-gray-500 uppercase">Value</span>
                                <code class="flex-1 rounded bg-white border border-amber-200 px-2 py-1 text-xs font-mono text-gray-800 select-all break-all">
                                    {{ domain.txt_record_value }}
                                </code>
                                <button
                                    @click="copyToClipboard(domain.txt_record_value!, domain.id * 10 + 1)"
                                    class="text-xs text-amber-700 hover:text-amber-900"
                                >{{ copiedId === domain.id * 10 + 1 ? 'Copied!' : 'Copy' }}</button>
                            </div>
                        </div>
                        <p class="text-xs text-amber-700">
                            DNS changes can take up to 48 hours to propagate. Click "Verify DNS" once the record is in place.
                        </p>
                    </div>

                    <!-- Post-verify DNS instructions -->
                    <div
                        v-if="domain.type === 'custom' && domain.is_verified && domain.ssl_status === 'pending'"
                        class="rounded-lg bg-green-50 border border-green-200 p-3 text-sm text-green-800"
                    >
                        <p class="font-medium">Domain verified! Now point your DNS to us:</p>
                        <p class="mt-1 text-xs">
                            Add a <code class="font-mono bg-white px-1 rounded border border-green-200">CNAME</code> record
                            for <code class="font-mono bg-white px-1 rounded border border-green-200">{{ domain.domain }}</code>
                            pointing to <code class="font-mono bg-white px-1 rounded border border-green-200">app.{{ base_domain }}</code>.
                            SSL will be provisioned automatically within a few minutes of the CNAME propagating.
                        </p>
                    </div>
                </div>

                <div v-if="domains.length === 0" class="p-8 text-center text-sm text-gray-500">
                    No domains yet. Add a custom domain above.
                </div>
            </div>

        </div>
    </AppLayout>
</template>
