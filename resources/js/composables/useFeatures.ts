import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

/**
 * Provides feature-flag and plan-limit helpers sourced from Inertia shared props.
 *
 * Usage:
 *   const { hasFeature } = useFeatures()
 *   if (hasFeature('layaway')) { ... }
 */
export function useFeatures() {
    const page = usePage()

    const features = computed(() => (page.props.features as string[]) ?? [])

    function hasFeature(key: string): boolean {
        return features.value.includes(key)
    }

    function hasAnyFeature(...keys: string[]): boolean {
        return keys.some(k => features.value.includes(k))
    }

    function hasAllFeatures(...keys: string[]): boolean {
        return keys.every(k => features.value.includes(k))
    }

    return { features, hasFeature, hasAnyFeature, hasAllFeatures }
}
