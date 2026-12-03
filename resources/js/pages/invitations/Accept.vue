<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';

interface InvitationProps {
    email: string;
    role: string;
    tenant_name: string;
    token: string;
}

const props = defineProps<{ invitation: InvitationProps }>();

const form = useForm({
    name:                  '',
    password:              '',
    password_confirmation: '',
});

function accept() {
    form.post(`/invitations/${props.invitation.token}/accept`);
}
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-muted/40 p-4">
        <div class="w-full max-w-sm space-y-6">

            <div class="text-center space-y-1">
                <h1 class="text-2xl font-bold">Accept Invitation</h1>
                <p class="text-muted-foreground text-sm">
                    You've been invited to join <strong>{{ invitation.tenant_name }}</strong>
                    as a <strong>{{ invitation.role }}</strong>.
                </p>
            </div>

            <div class="rounded-xl border bg-card p-6 space-y-4">
                <div class="space-y-1">
                    <Label>Email</Label>
                    <Input :value="invitation.email" disabled />
                </div>

                <div class="space-y-1">
                    <Label>Your name</Label>
                    <Input
                        v-model="form.name"
                        placeholder="Full name"
                        :class="form.errors.name ? 'border-destructive' : ''"
                    />
                    <p v-if="form.errors.name" class="text-xs text-destructive">{{ form.errors.name }}</p>
                </div>

                <div class="space-y-1">
                    <Label>Password</Label>
                    <Input
                        v-model="form.password"
                        type="password"
                        placeholder="Min. 8 characters"
                        :class="form.errors.password ? 'border-destructive' : ''"
                    />
                    <p v-if="form.errors.password" class="text-xs text-destructive">{{ form.errors.password }}</p>
                </div>

                <div class="space-y-1">
                    <Label>Confirm password</Label>
                    <Input
                        v-model="form.password_confirmation"
                        type="password"
                        :class="form.errors.password_confirmation ? 'border-destructive' : ''"
                    />
                </div>

                <Button class="w-full" @click="accept" :disabled="form.processing">
                    {{ form.processing ? 'Creating account…' : 'Create account & join' }}
                </Button>
            </div>

        </div>
    </div>
</template>
