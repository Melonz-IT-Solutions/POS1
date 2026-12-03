<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Ban, Mail, ArrowLeft } from '@lucide/vue'

defineProps<{ tenant_name: string }>()
</script>

<template>
    <Head title="Account Suspended" />

    <div class="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-6">
        <div class="w-full max-w-md space-y-6 text-center">

            <!-- Icon -->
            <div class="flex justify-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-full bg-red-100">
                    <Ban class="h-8 w-8 text-red-600" />
                </div>
            </div>

            <!-- Heading -->
            <div class="space-y-2">
                <h1 class="text-2xl font-bold text-gray-900">Account Suspended</h1>
                <p class="text-gray-600 text-sm">
                    <span class="font-medium">{{ tenant_name }}</span> has been temporarily suspended.
                </p>
            </div>

            <!-- Message card -->
            <div class="rounded-xl border border-red-200 bg-red-50 p-5 text-left space-y-3">
                <p class="text-sm text-gray-700 leading-relaxed">
                    Access to this account has been disabled. This may be due to:
                </p>
                <ul class="text-sm text-gray-600 space-y-1 ml-4 list-disc">
                    <li>An outstanding payment issue</li>
                    <li>A violation of our terms of service</li>
                    <li>A request from the account owner</li>
                </ul>
            </div>

            <!-- CTA -->
            <div class="space-y-3">
                <a
                    href="mailto:support@pos1.ph"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-gray-800"
                >
                    <Mail class="h-4 w-4" />
                    Contact Support
                </a>

                <a
                    href="/"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Go to Homepage
                </a>
            </div>

            <p class="text-xs text-gray-400">
                If you believe this is an error, please email support@pos1.ph with your account details.
            </p>

        </div>
    </div>
</template>
