<script setup lang="ts">
import { computed, ref, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { X, AlertTriangle, Info, AlertCircle } from '@lucide/vue'

interface AnnouncementItem {
    id: number
    title: string
    body: string | null
    type: 'info' | 'warning' | 'danger'
}

const page = usePage()
const announcements = computed(() => (page.props.announcements as AnnouncementItem[]) ?? [])

const STORAGE_KEY = 'dismissed_announcements'
const dismissed = ref<number[]>([])

onMounted(() => {
    try {
        dismissed.value = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    } catch {
        dismissed.value = []
    }
})

const visible = computed(() =>
    announcements.value.filter(a => !dismissed.value.includes(a.id))
)

function dismiss(id: number) {
    dismissed.value = [...dismissed.value, id]
    localStorage.setItem(STORAGE_KEY, JSON.stringify(dismissed.value))
}

const typeStyles: Record<AnnouncementItem['type'], string> = {
    info:    'bg-blue-50 border-blue-200 text-blue-800',
    warning: 'bg-amber-50 border-amber-200 text-amber-800',
    danger:  'bg-red-50 border-red-200 text-red-800',
}

const typeIcons: Record<AnnouncementItem['type'], any> = {
    info:    Info,
    warning: AlertTriangle,
    danger:  AlertCircle,
}
</script>

<template>
    <div v-for="item in visible" :key="item.id"
        :class="['border-b px-4 py-2.5 flex items-start gap-3 text-sm', typeStyles[item.type]]"
    >
        <component :is="typeIcons[item.type]" class="mt-0.5 h-4 w-4 shrink-0" />
        <div class="flex-1 min-w-0">
            <span class="font-semibold">{{ item.title }}</span>
            <span v-if="item.body" class="ml-1.5 opacity-80">{{ item.body }}</span>
        </div>
        <button
            type="button"
            @click="dismiss(item.id)"
            class="ml-2 shrink-0 opacity-60 hover:opacity-100 transition-opacity"
            :aria-label="`Dismiss: ${item.title}`"
        >
            <X class="h-4 w-4" />
        </button>
    </div>
</template>
