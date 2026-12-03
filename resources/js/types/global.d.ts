import type { Directive } from 'vue';
import type { Auth } from '@/types/auth';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

export interface TenantSharedProps {
    id: number;
    name: string;
    slug: string;
    status: string;
    plan: string | null;
    on_trial: boolean;
    trial_days_left: number;
    subscription_status: string | null;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            app_env: string;
            app_url: string;
            auth: Auth & { is_super_admin: boolean };
            sidebarOpen: boolean;
            alerts: { low_stock: number; draft_pos: number };
            tenant: TenantSharedProps | null;
            features: string[];
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: {
                type: 'success' | 'info' | 'warning' | 'error';
                message: string;
            } | null;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
