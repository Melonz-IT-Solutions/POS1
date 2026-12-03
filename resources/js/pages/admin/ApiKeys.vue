<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Badge } from '@/components/ui/badge'
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from '@/components/ui/dialog'
import { Alert, AlertDescription } from '@/components/ui/alert'
import * as ApiKeyController from '@/actions/App/Http/Controllers/Admin/ApiKeyController'
import { Plus, Trash2, KeyRound, Copy, Check } from '@lucide/vue'

interface ApiKey {
    id: number
    name: string
    last_used_at: string | null
    expires_at: string | null
    created_at: string
}

const props = defineProps<{
    apiKeys: ApiKey[]
    newSecret: string | null
}>()

// ── Create dialog ────────────────────────────────────────────────────────────

const showCreate = ref(false)

const createForm = useForm({
    name: '',
    expires_at: '',
})

function submitCreate() {
    createForm.post(ApiKeyController.store(), {
        onSuccess: () => {
            showCreate.value = false
            createForm.reset()
        },
    })
}

// ── Revoke ───────────────────────────────────────────────────────────────────

function revokeKey(key: ApiKey) {
    if (!confirm(`Revoke "${key.name}"? This cannot be undone.`)) return
    router.delete(ApiKeyController.destroy({ apiKey: key.id }))
}

// ── Copy secret ──────────────────────────────────────────────────────────────

const copied = ref(false)

function copySecret() {
    if (!props.newSecret) return
    navigator.clipboard.writeText(props.newSecret)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2000)
}

// ── Helpers ──────────────────────────────────────────────────────────────────

function formatDate(dt: string | null): string {
    if (!dt) return '—'
    return new Date(dt).toLocaleDateString('en-PH', {
        year: 'numeric', month: 'short', day: 'numeric',
    })
}

function isExpired(key: ApiKey): boolean {
    return !!key.expires_at && new Date(key.expires_at) < new Date()
}
</script>

<template>
    <AppLayout>
        <Head title="API Keys" />

        <div class="p-6 space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">API Keys</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Use API keys to authenticate requests from external systems.
                        Send the key as a <code class="font-mono bg-muted px-1 rounded">Bearer</code> token in the
                        <code class="font-mono bg-muted px-1 rounded">Authorization</code> header.
                    </p>
                </div>
                <Button @click="showCreate = true">
                    <Plus class="w-4 h-4 mr-2" />
                    Create Key
                </Button>
            </div>

            <!-- One-time secret banner -->
            <Alert v-if="newSecret" class="border-green-500 bg-green-50 dark:bg-green-950">
                <AlertDescription>
                    <p class="font-semibold text-green-800 dark:text-green-200 mb-2">
                        Your new API key — copy it now, it won't be shown again.
                    </p>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 font-mono text-sm bg-white dark:bg-black border rounded px-3 py-2 select-all break-all">
                            {{ newSecret }}
                        </code>
                        <Button size="sm" variant="outline" @click="copySecret">
                            <Check v-if="copied" class="w-4 h-4 text-green-600" />
                            <Copy v-else class="w-4 h-4" />
                        </Button>
                    </div>
                </AlertDescription>
            </Alert>

            <!-- Empty state -->
            <div
                v-if="apiKeys.length === 0"
                class="flex flex-col items-center justify-center border border-dashed rounded-lg py-16 text-center"
            >
                <KeyRound class="w-10 h-10 text-muted-foreground mb-3" />
                <p class="font-medium">No API keys yet</p>
                <p class="text-sm text-muted-foreground mt-1">
                    Create a key to allow external systems to authenticate.
                </p>
            </div>

            <!-- Table -->
            <div v-else class="overflow-hidden rounded-lg border dark:border-gray-700">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Name</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Created</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Last used</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Expires</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        <tr v-for="key in apiKeys" :key="key.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 font-medium">{{ key.name }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ formatDate(key.created_at) }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ formatDate(key.last_used_at) }}</td>
                            <td class="px-4 py-3">
                                <Badge v-if="isExpired(key)" variant="destructive">Expired</Badge>
                                <span v-else class="text-sm text-gray-500">{{ formatDate(key.expires_at) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="text-destructive hover:text-destructive"
                                    @click="revokeKey(key)"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Create dialog -->
        <Dialog v-model:open="showCreate">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Create API Key</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitCreate" class="space-y-4">
                    <div class="space-y-1">
                        <Label for="key-name">Name</Label>
                        <Input
                            id="key-name"
                            v-model="createForm.name"
                            placeholder="e.g. ERP Integration"
                            autofocus
                        />
                        <p v-if="createForm.errors.name" class="text-xs text-destructive">{{ createForm.errors.name }}</p>
                    </div>

                    <div class="space-y-1">
                        <Label for="key-expires">Expiry date <span class="text-muted-foreground">(optional)</span></Label>
                        <Input
                            id="key-expires"
                            v-model="createForm.expires_at"
                            type="date"
                        />
                        <p v-if="createForm.errors.expires_at" class="text-xs text-destructive">{{ createForm.errors.expires_at }}</p>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showCreate = false">Cancel</Button>
                        <Button type="submit" :disabled="createForm.processing">Create</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
