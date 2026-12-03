<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import SuperAdminProfileController from '@/actions/App/Http/Controllers/SuperAdmin/ProfileController'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AppLayout from '@/layouts/PlatformLayout.vue'

defineOptions({ layout: AppLayout })

const page = usePage()
const user = computed(() => page.props.auth.user)
</script>

<template>
    <Head title="Profile — Platform" />

    <div class="max-w-lg px-4 py-8 space-y-6">
        <Heading
            title="Profile"
            description="Update your platform admin name and email address."
        />

        <Form
            v-bind="SuperAdminProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError :message="errors.email" />
            </div>

            <Button type="submit" :disabled="processing">
                {{ processing ? 'Saving…' : 'Save' }}
            </Button>
        </Form>
    </div>
</template>
