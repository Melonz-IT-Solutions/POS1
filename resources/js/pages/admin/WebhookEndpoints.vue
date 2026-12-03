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
import { Checkbox } from '@/components/ui/checkbox'
import * as WebhookEndpointController from '@/actions/App/Http/Controllers/Admin/WebhookEndpointController'
import { Plus, Pencil, Trash2, RefreshCw, Webhook } from '@lucide/vue'

interface WebhookEndpoint {
    id: number
    url: string
    events: string[]
    is_active: boolean
    description: string | null
    created_at: string
}

const props = defineProps<{
    endpoints: WebhookEndpoint[]
    availableEvents: string[]
}>()

// ── Create dialog ────────────────────────────────────────────────────────────

const showCreate = ref(false)

const createForm = useForm({
    url: '',
    events: [] as string[],
    description: '',
    is_active: true,
})

function submitCreate() {
    createForm.post(WebhookEndpointController.store(), {
        onSuccess: () => {
            showCreate.value = false
            createForm.reset()
        },
    })
}

// ── Edit dialog ──────────────────────────────────────────────────────────────

const editingEndpoint = ref<WebhookEndpoint | null>(null)

const editForm = useForm({
    url: '',
    events: [] as string[],
    description: '',
    is_active: true,
})

function openEdit(ep: WebhookEndpoint) {
    editingEndpoint.value = ep
    editForm.url = ep.url
    editForm.events = [...ep.events]
    editForm.description = ep.description ?? ''
    editForm.is_active = ep.is_active
}

function submitEdit() {
    if (!editingEndpoint.value) return
    editForm.put(WebhookEndpointController.update({ webhookEndpoint: editingEndpoint.value.id }), {
        onSuccess: () => {
            editingEndpoint.value = null
        },
    })
}

// ── Delete & rotate ──────────────────────────────────────────────────────────

function deleteEndpoint(ep: WebhookEndpoint) {
    if (!confirm(`Delete webhook endpoint for ${ep.url}?`)) return
    router.delete(WebhookEndpointController.destroy({ webhookEndpoint: ep.id }))
}

function rotateSecret(ep: WebhookEndpoint) {
    if (!confirm('Rotate secret? Your receiver must be updated with the new value.')) return
    router.post(WebhookEndpointController.rotateSecret({ webhookEndpoint: ep.id }))
}

// ── Helpers ──────────────────────────────────────────────────────────────────

function toggleCreateEvent(event: string) {
    const idx = createForm.events.indexOf(event)
    if (idx === -1) createForm.events.push(event)
    else createForm.events.splice(idx, 1)
}

function toggleEditEvent(event: string) {
    const idx = editForm.events.indexOf(event)
    if (idx === -1) editForm.events.push(event)
    else editForm.events.splice(idx, 1)
}

function eventBadgeVariant(event: string): 'default' | 'secondary' | 'destructive' {
    if (event.includes('voided')) return 'destructive'
    if (event.includes('refunded')) return 'secondary'
    return 'default'
}
</script>

<template>
    <AppLayout>
        <Head title="Webhook Endpoints" />

        <div class="p-6 space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold">Webhook Endpoints</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Receive real-time event notifications at your URL with HMAC-SHA256 signatures.
                    </p>
                </div>
                <Button @click="showCreate = true">
                    <Plus class="w-4 h-4 mr-2" />
                    Add Endpoint
                </Button>
            </div>

            <!-- Empty state -->
            <div
                v-if="endpoints.length === 0"
                class="flex flex-col items-center justify-center border border-dashed rounded-lg py-16 text-center"
            >
                <Webhook class="w-10 h-10 text-muted-foreground mb-3" />
                <p class="font-medium">No webhook endpoints yet</p>
                <p class="text-sm text-muted-foreground mt-1">
                    Add an endpoint to start receiving sale events.
                </p>
            </div>

            <!-- Table -->
            <div v-else class="overflow-hidden rounded-lg border dark:border-gray-700">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">URL</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Events</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        <tr v-for="ep in endpoints" :key="ep.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3">
                                <div class="max-w-xs truncate font-mono text-sm">{{ ep.url }}</div>
                                <div v-if="ep.description" class="mt-0.5 text-xs text-gray-400">{{ ep.description }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <Badge v-for="ev in ep.events" :key="ev" :variant="eventBadgeVariant(ev)" class="text-xs">
                                        {{ ev }}
                                    </Badge>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="ep.is_active ? 'default' : 'secondary'">
                                    {{ ep.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <Button variant="ghost" size="sm" @click="openEdit(ep)"><Pencil class="w-4 h-4" /></Button>
                                    <Button variant="ghost" size="sm" title="Rotate secret" @click="rotateSecret(ep)"><RefreshCw class="w-4 h-4" /></Button>
                                    <Button variant="ghost" size="sm" class="text-destructive hover:text-destructive" @click="deleteEndpoint(ep)"><Trash2 class="w-4 h-4" /></Button>
                                </div>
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
                    <DialogTitle>Add Webhook Endpoint</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitCreate" class="space-y-4">
                    <div class="space-y-1">
                        <Label>URL</Label>
                        <Input v-model="createForm.url" placeholder="https://example.com/webhooks" />
                        <p v-if="createForm.errors.url" class="text-xs text-destructive">{{ createForm.errors.url }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label>Events</Label>
                        <div v-for="ev in availableEvents" :key="ev" class="flex items-center gap-2">
                            <Checkbox
                                :id="`create-ev-${ev}`"
                                :checked="createForm.events.includes(ev)"
                                @update:checked="toggleCreateEvent(ev)"
                            />
                            <Label :for="`create-ev-${ev}`" class="font-mono text-sm cursor-pointer">{{ ev }}</Label>
                        </div>
                        <p v-if="createForm.errors.events" class="text-xs text-destructive">{{ createForm.errors.events }}</p>
                    </div>

                    <div class="space-y-1">
                        <Label>Description <span class="text-muted-foreground">(optional)</span></Label>
                        <Input v-model="createForm.description" placeholder="e.g. ERP sync" />
                    </div>

                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="create-active"
                            v-model:checked="createForm.is_active"
                        />
                        <Label for="create-active" class="cursor-pointer">Active</Label>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="showCreate = false">Cancel</Button>
                        <Button type="submit" :disabled="createForm.processing">Create</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit dialog -->
        <Dialog :open="!!editingEndpoint" @update:open="v => { if (!v) editingEndpoint = null }">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Edit Webhook Endpoint</DialogTitle>
                </DialogHeader>
                <form @submit.prevent="submitEdit" class="space-y-4">
                    <div class="space-y-1">
                        <Label>URL</Label>
                        <Input v-model="editForm.url" />
                        <p v-if="editForm.errors.url" class="text-xs text-destructive">{{ editForm.errors.url }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label>Events</Label>
                        <div v-for="ev in availableEvents" :key="ev" class="flex items-center gap-2">
                            <Checkbox
                                :id="`edit-ev-${ev}`"
                                :checked="editForm.events.includes(ev)"
                                @update:checked="toggleEditEvent(ev)"
                            />
                            <Label :for="`edit-ev-${ev}`" class="font-mono text-sm cursor-pointer">{{ ev }}</Label>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label>Description <span class="text-muted-foreground">(optional)</span></Label>
                        <Input v-model="editForm.description" />
                    </div>

                    <div class="flex items-center gap-2">
                        <Checkbox
                            id="edit-active"
                            v-model:checked="editForm.is_active"
                        />
                        <Label for="edit-active" class="cursor-pointer">Active</Label>
                    </div>

                    <DialogFooter>
                        <Button type="button" variant="outline" @click="editingEndpoint = null">Cancel</Button>
                        <Button type="submit" :disabled="editForm.processing">Save</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
