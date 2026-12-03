<script setup lang="ts">
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { AlertCircle, AlertTriangle, Bell, Info, Pencil, Plus, Trash2 } from '@lucide/vue'
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import * as AnnouncementController from '@/actions/App/Http/Controllers/SuperAdmin/AnnouncementController'

interface Announcement {
    id: number
    title: string
    body: string | null
    type: 'info' | 'warning' | 'danger'
    is_active: boolean
    starts_at: string | null
    ends_at: string | null
    created_by: { name: string } | null
    created_at: string
}

const props = defineProps<{ announcements: Announcement[] }>()

// ── form state ───────────────────────────────────────────────────────────────

const editing = ref<Announcement | null>(null)
const showForm = ref(false)

const form = useForm({
    title:     '',
    body:      '',
    type:      'info' as 'info' | 'warning' | 'danger',
    is_active: true,
    starts_at: '',
    ends_at:   '',
})

function openCreate() {
    editing.value = null
    form.reset()
    form.type      = 'info'
    form.is_active = true
    showForm.value = true
}

function openEdit(a: Announcement) {
    editing.value  = a
    form.title     = a.title
    form.body      = a.body ?? ''
    form.type      = a.type
    form.is_active = a.is_active
    form.starts_at = a.starts_at ? a.starts_at.substring(0, 16) : ''
    form.ends_at   = a.ends_at   ? a.ends_at.substring(0, 16)   : ''
    showForm.value = true
}

function cancel() {
    showForm.value = false
    editing.value  = null
}

function submit() {
    if (editing.value) {
        form.put(AnnouncementController.update.url({ announcement: editing.value.id }), {
            onSuccess: () => { showForm.value = false; editing.value = null },
        })
    } else {
        form.post(AnnouncementController.store.url(), {
            onSuccess: () => { showForm.value = false },
        })
    }
}

function destroy(a: Announcement) {
    if (!confirm(`Delete "${a.title}"?`)) return
    useForm({}).delete(AnnouncementController.destroy.url({ announcement: a.id }))
}

// ── display helpers ──────────────────────────────────────────────────────────

const typeConfig = {
    info:    { label: 'Info',    icon: Info,          bg: 'bg-blue-100 text-blue-700' },
    warning: { label: 'Warning', icon: AlertTriangle,  bg: 'bg-amber-100 text-amber-700' },
    danger:  { label: 'Danger',  icon: AlertCircle,    bg: 'bg-red-100 text-red-700' },
}

function fmt(dt: string | null) {
    if (!dt) return '—'
    return new Date(dt).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })
}
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Super Admin', href: '/super-admin' }, { title: 'Announcements', href: AnnouncementController.index.url() }]">
        <div class="p-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Announcements</h1>
                    <p class="text-muted-foreground text-sm">Broadcast messages shown to all logged-in users.</p>
                </div>
                <Button @click="openCreate">
                    <Plus class="h-4 w-4 mr-1.5" /> New Announcement
                </Button>
            </div>

            <!-- ── Inline form ─────────────────────────────────────────────── -->
            <div v-if="showForm" class="rounded-xl border p-5 space-y-4">
                <h2 class="font-semibold">{{ editing ? 'Edit Announcement' : 'New Announcement' }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2 grid gap-2">
                        <Label for="ann-title">Title</Label>
                        <Input id="ann-title" v-model="form.title" maxlength="150" placeholder="e.g. Scheduled maintenance on Dec 1" />
                        <p v-if="form.errors.title" class="text-xs text-destructive">{{ form.errors.title }}</p>
                    </div>

                    <div class="sm:col-span-2 grid gap-2">
                        <Label for="ann-body">Body (optional)</Label>
                        <textarea
                            id="ann-body"
                            v-model="form.body"
                            rows="2"
                            maxlength="1000"
                            placeholder="Additional details…"
                            class="border-input bg-transparent text-sm rounded-md border px-3 py-2 w-full resize-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="ann-type">Type</Label>
                        <select
                            id="ann-type"
                            v-model="form.type"
                            class="border-input bg-transparent text-sm rounded-md border px-3 py-2 w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <option value="info">Info</option>
                            <option value="warning">Warning</option>
                            <option value="danger">Danger</option>
                        </select>
                    </div>

                    <div class="grid gap-2">
                        <Label>Active</Label>
                        <div class="flex items-center gap-2 pt-2">
                            <button
                                type="button"
                                @click="form.is_active = !form.is_active"
                                :class="['relative h-6 w-11 rounded-full transition-colors', form.is_active ? 'bg-primary' : 'bg-muted']"
                            >
                                <span :class="['block h-5 w-5 rounded-full bg-white shadow-sm transition-transform', form.is_active ? 'translate-x-5' : 'translate-x-0.5']" />
                            </button>
                            <span class="text-sm text-muted-foreground">{{ form.is_active ? 'Yes' : 'No' }}</span>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="ann-starts">Start (optional)</Label>
                        <Input id="ann-starts" type="datetime-local" v-model="form.starts_at" />
                        <p v-if="form.errors.starts_at" class="text-xs text-destructive">{{ form.errors.starts_at }}</p>
                    </div>

                    <div class="grid gap-2">
                        <Label for="ann-ends">End (optional)</Label>
                        <Input id="ann-ends" type="datetime-local" v-model="form.ends_at" />
                        <p v-if="form.errors.ends_at" class="text-xs text-destructive">{{ form.errors.ends_at }}</p>
                    </div>
                </div>

                <div class="flex gap-2">
                    <Button @click="submit" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : (editing ? 'Update' : 'Create') }}
                    </Button>
                    <Button variant="outline" @click="cancel">Cancel</Button>
                </div>
            </div>

            <!-- ── Table ──────────────────────────────────────────────────── -->
            <div class="rounded-xl border overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="text-left px-4 py-3 font-medium">Title</th>
                            <th class="text-left px-4 py-3 font-medium hidden sm:table-cell">Type</th>
                            <th class="text-left px-4 py-3 font-medium hidden md:table-cell">Active</th>
                            <th class="text-left px-4 py-3 font-medium hidden lg:table-cell">Window</th>
                            <th class="text-left px-4 py-3 font-medium hidden lg:table-cell">By</th>
                            <th class="px-4 py-3" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="announcements.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                                <Bell class="h-8 w-8 mx-auto mb-2 opacity-30" />
                                No announcements yet
                            </td>
                        </tr>
                        <tr v-for="a in announcements" :key="a.id" class="border-t hover:bg-muted/30">
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ a.title }}</p>
                                <p v-if="a.body" class="text-xs text-muted-foreground truncate max-w-xs">{{ a.body }}</p>
                            </td>
                            <td class="px-4 py-3 hidden sm:table-cell">
                                <span :class="['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium', typeConfig[a.type].bg]">
                                    <component :is="typeConfig[a.type].icon" class="h-3 w-3" />
                                    {{ typeConfig[a.type].label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell">
                                <span :class="['text-xs font-medium', a.is_active ? 'text-green-600' : 'text-muted-foreground']">
                                    {{ a.is_active ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden lg:table-cell text-muted-foreground text-xs">
                                {{ fmt(a.starts_at) }} → {{ fmt(a.ends_at) }}
                            </td>
                            <td class="px-4 py-3 hidden lg:table-cell text-muted-foreground text-xs">
                                {{ a.created_by?.name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <Button variant="ghost" size="icon" @click="openEdit(a)" class="h-8 w-8">
                                        <Pencil class="h-3.5 w-3.5" />
                                    </Button>
                                    <Button variant="ghost" size="icon" @click="destroy(a)" class="h-8 w-8 text-destructive hover:text-destructive">
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
