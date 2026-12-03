<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import { Input } from '@/components/ui/input'
import * as ReceiptLogoController from '@/actions/App/Http/Controllers/Admin/ReceiptLogoController'
import { ImageOff, Upload, Trash2 } from '@lucide/vue'

const props = defineProps<{
    logoUrl: string | null
}>()

const uploadForm = useForm({ logo: null as File | null })
const preview    = ref<string | null>(props.logoUrl)

function onFileChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0]
    if (!file) return
    uploadForm.logo = file
    preview.value   = URL.createObjectURL(file)
}

function submitUpload() {
    uploadForm.post(ReceiptLogoController.store(), {
        forceFormData: true,
        onSuccess: () => { uploadForm.reset() },
    })
}

function removeLogo() {
    if (!confirm('Remove the receipt logo?')) return
    router.delete(ReceiptLogoController.destroy(), {
        onSuccess: () => { preview.value = null },
    })
}
</script>

<template>
    <AppLayout>
        <Head title="Receipt Logo" />

        <div class="p-6 max-w-xl space-y-6">
            <div>
                <h1 class="text-2xl font-semibold">Receipt Logo</h1>
                <p class="text-sm text-muted-foreground mt-1">
                    Upload a PNG or JPEG logo to display at the top of printed receipts.
                    Max 2 MB, recommended size 400 × 150 px.
                </p>
            </div>

            <!-- Current logo preview -->
            <div class="border rounded-lg p-6 flex flex-col items-center gap-4">
                <img
                    v-if="preview"
                    :src="preview"
                    alt="Receipt logo"
                    class="max-h-32 max-w-full object-contain"
                />
                <div v-else class="flex flex-col items-center text-muted-foreground gap-2">
                    <ImageOff class="w-10 h-10" />
                    <span class="text-sm">No logo uploaded</span>
                </div>

                <Button
                    v-if="logoUrl && !uploadForm.logo"
                    variant="destructive"
                    size="sm"
                    @click="removeLogo"
                >
                    <Trash2 class="w-4 h-4 mr-2" />
                    Remove logo
                </Button>
            </div>

            <!-- Upload form -->
            <form @submit.prevent="submitUpload" class="space-y-4">
                <div class="space-y-1">
                    <Label for="logo-file">New logo</Label>
                    <Input
                        id="logo-file"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @change="onFileChange"
                    />
                    <p v-if="uploadForm.errors.logo" class="text-xs text-destructive">
                        {{ uploadForm.errors.logo }}
                    </p>
                </div>

                <Button
                    type="submit"
                    :disabled="!uploadForm.logo || uploadForm.processing"
                >
                    <Upload class="w-4 h-4 mr-2" />
                    Upload logo
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
