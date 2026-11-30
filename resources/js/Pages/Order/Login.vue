<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import OrderShell from '@/Components/OrderShell.vue';

defineProps<{
    google_enabled: boolean;
    dev_login_enabled: boolean;
    error?: string | null;
}>();
</script>

<template>
    <Head title="Portal Order — PT. Hariq Sakti Konstruksindo" />

    <OrderShell
        title="Portal Order & Proposal"
        subtitle="Ajukan proposal proyek Anda, pantau statusnya, dan lakukan negosiasi langsung dengan tim kami."
    >
        <div class="max-w-md mx-auto bg-white border border-zinc-200 rounded-2xl shadow-sm p-8 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-orange-50 border border-orange-200 flex items-center justify-center mb-5">
                <svg class="w-7 h-7 text-brand-orange" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h2 class="text-xl font-display font-bold text-zinc-950">Masuk untuk Mengajukan Proposal</h2>
            <p class="text-sm text-zinc-600 mt-2 leading-relaxed">
                Gunakan akun Google Anda. Kami hanya mengambil nama, email, dan foto profil untuk memastikan pengajuan berasal dari klien yang valid.
            </p>

            <p v-if="error" class="mt-5 text-sm text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-4 py-3">{{ error }}</p>

            <a
                v-if="google_enabled"
                href="/order/auth/google"
                class="mt-6 inline-flex w-full items-center justify-center gap-3 px-5 py-3 border border-zinc-300 rounded-lg bg-white hover:bg-zinc-50 font-semibold text-sm text-zinc-800 transition-colors"
            >
                <svg class="w-5 h-5" viewBox="0 0 48 48">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z" />
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z" />
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
                </svg>
                Lanjutkan dengan Google
            </a>

            <p v-else class="mt-6 text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
                Login Google belum dikonfigurasi pada server ini.
            </p>

            <a
                v-if="dev_login_enabled"
                href="/order/auth/dev"
                class="mt-3 inline-flex w-full items-center justify-center px-5 py-3 border border-dashed border-zinc-400 rounded-lg text-xs font-bold uppercase tracking-wider text-zinc-600 hover:bg-zinc-50 transition-colors"
            >
                Login Uji Coba (khusus lokal)
            </a>
        </div>

        <p class="text-center text-xs text-zinc-500 mt-6">
            Hanya ingin bertanya? Gunakan form kontak di
            <a href="/#kontak" class="text-brand-orange font-semibold hover:underline">halaman utama</a>.
        </p>
    </OrderShell>
</template>

