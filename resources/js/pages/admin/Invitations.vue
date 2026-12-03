<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Mail, RefreshCw, Trash2, UserPlus } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import * as TeamInvitationController from '@/actions/App/Http/Controllers/Admin/TeamInvitationController';

interface Invitation {
    id: number;
    email: string;
    role: string;
    accepted_at: string | null;
    expires_at: string;
    invited_by: { name: string } | null;
}

const props = defineProps<{
    invitations: Invitation[];
    roles: string[];
}>();

const form = useForm({ email: '', role: 'Cashier' });

function invite() {
    form.post(TeamInvitationController.store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function resend(id: number) {
    useForm({}).post(TeamInvitationController.resend.url({ teamInvitation: id }), {
        preserveScroll: true,
    });
}

function revoke(id: number) {
    if (confirm('Revoke this invitation?')) {
        useForm({}).delete(TeamInvitationController.destroy.url({ teamInvitation: id }), {
            preserveScroll: true,
        });
    }
}

function statusLabel(inv: Invitation): { text: string; cls: string } {
    if (inv.accepted_at) return { text: 'Accepted', cls: 'bg-green-100 text-green-700' };
    if (new Date(inv.expires_at) < new Date()) return { text: 'Expired', cls: 'bg-red-100 text-red-700' };
    return { text: 'Pending', cls: 'bg-amber-100 text-amber-700' };
}
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Team Invitations', href: TeamInvitationController.index.url() }]">
        <div class="p-6 space-y-6 max-w-3xl">

            <div>
                <h1 class="text-2xl font-bold">Team Invitations</h1>
                <p class="text-muted-foreground text-sm mt-1">
                    Invite staff members to join your store via email.
                </p>
            </div>

            <!-- Invite form -->
            <div class="rounded-xl border p-6 space-y-4">
                <h2 class="font-semibold text-base border-b pb-3 flex items-center gap-2">
                    <UserPlus class="h-4 w-4" />
                    Send Invitation
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto_auto] gap-3 items-end">
                    <div class="space-y-1">
                        <Label>Email address</Label>
                        <Input
                            v-model="form.email"
                            type="email"
                            placeholder="staff@example.com"
                            @keydown.enter.prevent="invite"
                        />
                        <p v-if="form.errors.email" class="text-xs text-destructive">{{ form.errors.email }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label>Role</Label>
                        <select
                            v-model="form.role"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus:outline-none focus:ring-1 focus:ring-ring"
                        >
                            <option v-for="r in roles" :key="r" :value="r">{{ r }}</option>
                        </select>
                    </div>
                    <Button @click="invite" :disabled="form.processing">
                        <Mail class="h-4 w-4 mr-1.5" />
                        Send
                    </Button>
                </div>
            </div>

            <!-- Invitation list -->
            <div class="rounded-xl border overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="text-left px-4 py-3 font-medium text-muted-foreground text-xs uppercase tracking-wide">Email</th>
                            <th class="text-left px-4 py-3 font-medium text-muted-foreground text-xs uppercase tracking-wide">Role</th>
                            <th class="text-left px-4 py-3 font-medium text-muted-foreground text-xs uppercase tracking-wide">Status</th>
                            <th class="text-left px-4 py-3 font-medium text-muted-foreground text-xs uppercase tracking-wide">Invited by</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="invitations.length === 0">
                            <td colspan="5" class="text-center text-muted-foreground py-10 text-sm">
                                No invitations sent yet.
                            </td>
                        </tr>
                        <tr
                            v-for="inv in invitations"
                            :key="inv.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3 font-medium">{{ inv.email }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ inv.role }}</td>
                            <td class="px-4 py-3">
                                <span :class="['inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium', statusLabel(inv).cls]">
                                    {{ statusLabel(inv).text }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground text-xs">
                                {{ inv.invited_by?.name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="!inv.accepted_at" class="flex items-center gap-2 justify-end">
                                    <button
                                        @click="resend(inv.id)"
                                        class="p-1.5 rounded hover:bg-muted text-muted-foreground"
                                        title="Resend"
                                    >
                                        <RefreshCw class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        @click="revoke(inv.id)"
                                        class="p-1.5 rounded hover:bg-muted text-destructive"
                                        title="Revoke"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </AppLayout>
</template>
