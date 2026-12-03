<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import * as DataExportController from '@/actions/App/Http/Controllers/Admin/DataExportController'
import { Package, Users, ShoppingCart, Download } from '@lucide/vue'

const salesFrom = ref('')
const salesTo   = ref('')

function exportUrl(base: string, params: Record<string, string> = {}): string {
    const q = Object.entries(params)
        .filter(([, v]) => v)
        .map(([k, v]) => `${k}=${encodeURIComponent(v)}`)
        .join('&')
    return q ? `${base}?${q}` : base
}
</script>

<template>
    <AppLayout>
        <Head title="Data Export" />

        <div class="p-6 space-y-6">
            <div>
                <h1 class="text-2xl font-semibold">Data Export</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Download your business data as CSV files. All exports include a UTF-8 BOM for Excel compatibility.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

                <!-- Products -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-blue-100 dark:bg-blue-900">
                                <Package class="w-5 h-5 text-blue-600 dark:text-blue-300" />
                            </div>
                            <div>
                                <CardTitle class="text-base">Products</CardTitle>
                                <CardDescription>Name, SKU, pricing, stock levels</CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <a :href="DataExportController.products.url()" download>
                            <Button class="w-full" variant="outline">
                                <Download class="w-4 h-4 mr-2" />
                                Download CSV
                            </Button>
                        </a>
                    </CardContent>
                </Card>

                <!-- Customers -->
                <Card>
                    <CardHeader class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-green-100 dark:bg-green-900">
                                <Users class="w-5 h-5 text-green-600 dark:text-green-300" />
                            </div>
                            <div>
                                <CardTitle class="text-base">Customers</CardTitle>
                                <CardDescription>Name, contact, loyalty points</CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <a :href="DataExportController.customers.url()" download>
                            <Button class="w-full" variant="outline">
                                <Download class="w-4 h-4 mr-2" />
                                Download CSV
                            </Button>
                        </a>
                    </CardContent>
                </Card>

                <!-- Sales -->
                <Card class="sm:col-span-2 lg:col-span-1">
                    <CardHeader class="pb-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-purple-100 dark:bg-purple-900">
                                <ShoppingCart class="w-5 h-5 text-purple-600 dark:text-purple-300" />
                            </div>
                            <div>
                                <CardTitle class="text-base">Sales</CardTitle>
                                <CardDescription>Receipts, totals, payment methods</CardDescription>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div class="space-y-1">
                                <Label class="text-xs">From</Label>
                                <Input v-model="salesFrom" type="date" class="text-sm" />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">To</Label>
                                <Input v-model="salesTo" type="date" class="text-sm" />
                            </div>
                        </div>
                        <a :href="exportUrl(DataExportController.sales.url(), { date_from: salesFrom, date_to: salesTo })" download>
                            <Button class="w-full" variant="outline">
                                <Download class="w-4 h-4 mr-2" />
                                Download CSV
                            </Button>
                        </a>
                    </CardContent>
                </Card>

            </div>
        </div>
    </AppLayout>
</template>
