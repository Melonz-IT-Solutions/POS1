<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Store } from '@lucide/vue';
import { register, login } from '@/routes';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const goToHome = () => {
    window.location.href = page.props.app_url;
};
</script>

<template>
    <Head title="Ready to start your business? — POS1" />

    <div class="bg-background text-foreground min-h-screen flex flex-col">
        <!-- Nav -->
        <header class="border-b">
            <nav class="mx-auto flex h-16 max-w-5xl items-center justify-between px-6">
                <a :href="page.props.app_url" class="flex items-center gap-2">
                    <img src="/images/pos_cover.png" alt="POS1" class="h-18" />
                    <!-- <span class="text-lg font-bold tracking-tight">POS<span class="text-primary">1</span></span> -->
                </a>
                <div class="flex items-center gap-2 text-sm">
                    <Link
                        :href="login()"
                        class="hover:bg-muted rounded-lg px-4 py-2 font-medium"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="bg-primary text-primary-foreground hover:bg-primary/90 rounded-lg px-4 py-2 font-medium"
                    >
                        Register Now
                    </Link>
                </div>
            </nav>
        </header>

        <!-- Main -->
        <main class="flex flex-1 items-center justify-center px-6 py-20">
            <div class="text-center max-w-lg">
                <!-- Icon -->
                <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-2xl bg-primary/10">
                    <Store class="h-10 w-10 text-primary" />
                </div>

                <!-- Heading -->
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
                    Ready to start your business?
                </h1>
                <p class="text-muted-foreground mt-4 text-base">
                    This store hasn't been set up yet. Create your free POS1 account and get your own
                    <span class="text-foreground font-medium">mystore.pos1.ph</span> in minutes.
                </p>

                <!-- Actions -->
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <Link
                        :href="register()"
                        class="bg-primary text-primary-foreground hover:bg-primary/90 shadow-primary/25 inline-flex items-center gap-2 rounded-xl px-6 py-3 font-semibold shadow-lg"
                    >
                        Register Now
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                    <Link
                        :href="login()"
                        class="hover:bg-muted inline-flex items-center gap-2 rounded-xl border px-6 py-3 font-semibold"
                    >
                        Already have an account? Log in
                    </Link>
                </div>
            </div>
        </main>

        <footer class="text-muted-foreground border-t py-6 text-center text-sm">
            © {{ new Date().getFullYear() }} POS1 — No.1 POS Software · Powered by
            <a href="/" class="hover:underline">Melonz IT Solutions</a>
        </footer>
    </div>
</template>
