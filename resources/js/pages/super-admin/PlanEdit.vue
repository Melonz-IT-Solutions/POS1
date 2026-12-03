<script setup lang="ts">
import AppLayout from '@/layouts/PlatformLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'
import * as PlanController from '@/actions/App/Http/Controllers/SuperAdmin/PlanController'

interface Feature { id: number; key: string; name: string }
interface PlanData {
    id: number
    code: string
    name: string
    price_monthly: number
    price_yearly: number
    max_products: number | null
    max_users: number | null
    is_active: boolean
    sort_order: number
    feature_ids: number[]
}

const props = defineProps<{
    plan: PlanData
    features: Feature[]
}>()

const form = useForm({
    name:          props.plan.name,
    price_monthly: props.plan.price_monthly,
    price_yearly:  props.plan.price_yearly,
    max_products:  props.plan.max_products as number | null | '',
    max_users:     props.plan.max_users as number | null | '',
    is_active:     props.plan.is_active,
    sort_order:    props.plan.sort_order,
    feature_ids:   [...props.plan.feature_ids],
})

function toggleFeature(featureId: number) {
    const idx = form.feature_ids.indexOf(featureId)
    if (idx === -1) {
        form.feature_ids.push(featureId)
    } else {
        form.feature_ids.splice(idx, 1)
    }
}

function hasFeature(featureId: number): boolean {
    return form.feature_ids.includes(featureId)
}

function submit() {
    form.put(PlanController.update.url(props.plan.id))
}

function peso(cents: number) {
    return (cents / 100).toFixed(2)
}
</script>

<template>
    <AppLayout>
        <Head :title="`Edit Plan — ${plan.name}`" />

        <div class="max-w-3xl px-4 py-8 space-y-6">

            <!-- Header -->
            <div class="flex items-center gap-3">
                <a :href="PlanController.index.url()" class="text-sm text-gray-500 hover:text-gray-900">← Plans</a>
                <span class="text-gray-300">/</span>
                <h1 class="text-xl font-semibold text-gray-900">
                    Edit — <span class="font-mono text-base text-gray-500">{{ plan.code }}</span>
                </h1>
            </div>

            <form @submit.prevent="submit" class="space-y-6">

                <!-- Basic info -->
                <div class="rounded-xl border border-gray-200 bg-white p-5 space-y-4">
                    <h2 class="text-sm font-semibold text-gray-700">Plan details</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Display name</label>
                            <input
                                v-model="form.name"
                                type="text"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                required
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-red-500">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Sort order</label>
                            <input
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Monthly price (centavos)</label>
                            <input
                                v-model.number="form.price_monthly"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p class="mt-0.5 text-xs text-gray-400">₱{{ peso(form.price_monthly || 0) }} / mo</p>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Yearly price (centavos)</label>
                            <input
                                v-model.number="form.price_yearly"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p class="mt-0.5 text-xs text-gray-400">₱{{ peso(form.price_yearly || 0) }} / yr</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Max products <span class="text-gray-400">(blank = unlimited)</span></label>
                            <input
                                v-model.number="form.max_products"
                                type="number"
                                min="1"
                                placeholder="Unlimited"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Max users <span class="text-gray-400">(blank = unlimited)</span></label>
                            <input
                                v-model.number="form.max_users"
                                type="number"
                                min="1"
                                placeholder="Unlimited"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <input
                            id="is_active"
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 rounded border-gray-300 text-blue-600"
                        />
                        <label for="is_active" class="text-sm text-gray-700">Plan is active (visible to new subscribers)</label>
                    </div>
                </div>

                <!-- Features -->
                <div class="rounded-xl border border-gray-200 bg-white p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-gray-700">Features</h2>
                        <span class="text-xs text-gray-400">{{ form.feature_ids.length }} / {{ features.length }} selected</span>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <label
                            v-for="feature in features"
                            :key="feature.id"
                            :class="[
                                'flex items-center gap-3 rounded-lg border p-3 cursor-pointer transition-colors',
                                hasFeature(feature.id)
                                    ? 'border-blue-300 bg-blue-50'
                                    : 'border-gray-200 hover:border-gray-300',
                            ]"
                        >
                            <input
                                type="checkbox"
                                :checked="hasFeature(feature.id)"
                                @change="toggleFeature(feature.id)"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 shrink-0"
                            />
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900">{{ feature.name }}</p>
                                <p class="text-xs font-mono text-gray-400">{{ feature.key }}</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3">
                    <a
                        :href="PlanController.index.url()"
                        class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 transition-colors"
                    >Cancel</a>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 transition-colors disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : 'Save changes' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
