<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Shield, Zap, Crown } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const page = usePage();
const tenant = computed(() => page.props.tenant as { plan: string | null; on_trial: boolean; trial_days_left: number } | null);

const planConfig = computed(() => {
    const code = tenant.value?.plan ?? 'free';
    if (code === 'pro_max') return { icon: Crown,  label: 'Pro Max', color: 'text-yellow-500' };
    if (code === 'pro')     return { icon: Zap,    label: 'Pro',     color: 'text-blue-500'   };
    return                         { icon: Shield, label: 'Free',    color: 'text-gray-400'   };
});

const goToHome = () => {
    window.location.href = page.props.app_url;
};
</script>

<template>
    <div
        class="flex aspect-square items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <AppLogoIcon @click="goToHome" class="size-5 fill-current text-white dark:text-black" />
    </div>
    <div class="ml-1 grid flex-1 text-left">
        <span class="truncate leading-tight font-bold text-xl"  @click="goToHome">POS<span style="color: #1F4FD8">1</span></span>
        <span class="flex items-center gap-1 text-[12px] text-primary bg-accent border border-primary px-1 py-0.5 rounded-md w-fit">
            <component :is="planConfig.icon" :class="['size-3 shrink-0', planConfig.color]" />
            {{ planConfig.label }}<template v-if="tenant?.on_trial && tenant.trial_days_left > 0"> · {{ tenant.trial_days_left }}d left</template>
        </span>
    </div>
</template>
