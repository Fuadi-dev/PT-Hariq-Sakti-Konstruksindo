<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import Navbar from '@/Components/Navbar.vue';

defineProps<{
    companySettings?: Record<string, any>;
    client?: { name: string; email: string; avatar?: string | null } | null;
    title: string;
    subtitle?: string;
}>();

const logout = () => router.post('/order/logout');
</script>

<template>
    <div class="bg-white text-zinc-900 selection:bg-orange-500 selection:text-white min-h-screen flex flex-col">
        <Navbar :company-settings="companySettings" current-page="order" />

        <main class="flex-grow pt-20 bg-zinc-50/60">
            <!-- Header -->
            <section class="border-b border-zinc-200 bg-zinc-950 text-white py-10 sm:py-14 relative overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-r from-orange-950/40 via-transparent to-zinc-950 pointer-events-none"></div>
                <div class="max-w-[1100px] mx-auto px-6 md:px-10 relative z-10 flex flex-col sm:flex-row sm:items-end justify-between gap-6">
                    <div>
                        <nav class="flex items-center gap-2 text-xs font-mono text-zinc-400 uppercase tracking-wider mb-4">
                            <Link href="/" class="hover:text-orange-400 transition-colors">Beranda</Link>
                            <span>/</span>
                            <Link href="/order" class="hover:text-orange-400 transition-colors">Portal Order</Link>
                        </nav>
                        <h1 class="text-3xl sm:text-4xl font-display font-extrabold">{{ title }}</h1>
                        <p v-if="subtitle" class="text-zinc-300 text-sm mt-2 max-w-xl">{{ subtitle }}</p>
                    </div>

                    <div v-if="client" class="flex items-center gap-3 bg-white/5 border border-white/10 rounded-xl px-4 py-3">
                        <img v-if="client.avatar" :src="client.avatar" referrerpolicy="no-referrer" alt="" class="w-9 h-9 rounded-full" />
                        <div v-else class="w-9 h-9 rounded-full bg-brand-orange flex items-center justify-center font-bold text-sm">
                            {{ client.name.charAt(0).toUpperCase() }}
                        </div>
                        <div class="text-xs leading-tight">
                            <p class="font-bold text-white">{{ client.name }}</p>
                            <p class="text-zinc-400">{{ client.email }}</p>
                        </div>
                        <button @click="logout" class="ml-2 text-[11px] font-bold uppercase tracking-wider text-orange-400 hover:text-white transition-colors">
                            Keluar
                        </button>
                    </div>
                </div>
            </section>

            <section class="py-10 sm:py-14">
                <div class="max-w-[1100px] mx-auto px-6 md:px-10">
                    <slot />
                </div>
            </section>
        </main>

        <footer class="bg-white py-8 border-t border-zinc-200 text-xs text-zinc-500">
            <div class="max-w-[1100px] mx-auto px-6 md:px-10 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p>© {{ new Date().getFullYear() }} {{ companySettings?.company_name ?? 'PT. Hariq Sakti Konstruksindo' }}.</p>
                <Link href="/" class="font-semibold uppercase tracking-wider hover:text-brand-orange transition-colors">← Kembali ke Website</Link>
            </div>
        </footer>
    </div>
</template>

