<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import OrderShell from '@/Components/OrderShell.vue';
import { formatRupiah, statusClass } from '@/lib/order';

interface ProposalSummary {
    code: string;
    project_name: string;
    deadline: string | null;
    service: string | null;
    client_budget: number;
    owner_offer: number | null;
    status: string;
    status_label: string;
    created_at: string;
}

defineProps<{
    company_settings: Record<string, any>;
    client: { name: string; email: string; avatar?: string | null };
    proposals: ProposalSummary[];
}>();
</script>

<template>
    <Head title="Dashboard Order — PT. Hariq Sakti Konstruksindo" />

    <OrderShell
        :company-settings="company_settings"
        :client="client"
        title="Dashboard Order"
        subtitle="Pantau status proposal Anda dan tanggapan dari tim kami."
    >
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-lg font-display font-bold text-zinc-950">Proposal Saya</h2>
            <Link
                href="/order/proposals/create"
                class="inline-flex items-center gap-2 px-5 py-2.5 bg-brand-orange hover:bg-zinc-950 text-white text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
            >
                + Ajukan Proposal Baru
            </Link>
        </div>

        <div v-if="proposals.length" class="grid gap-4">
            <Link
                v-for="p in proposals"
                :key="p.code"
                :href="`/order/proposals/${p.code}`"
                class="block bg-white border border-zinc-200 rounded-xl p-5 hover:border-brand-orange/50 hover:shadow-md transition-all"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-mono text-zinc-500">{{ p.code }} • {{ p.created_at }}</p>
                        <h3 class="text-base font-display font-bold text-zinc-950 mt-1">{{ p.project_name }}</h3>
                        <p class="text-xs text-zinc-600 mt-0.5">{{ p.service }}</p>
                        <p v-if="p.deadline" class="text-xs text-zinc-600 mt-1">Target selesai: <span class="font-semibold">{{ p.deadline }}</span></p>
                    </div>
                    <div class="sm:text-right">
                        <span class="inline-block px-3 py-1 rounded-full border text-[11px] font-bold uppercase tracking-wider" :class="statusClass(p.status)">
                            {{ p.status_label }}
                        </span>
                        <p class="text-xs text-zinc-600 mt-2">Budget Anda: <span class="font-bold text-zinc-900">{{ formatRupiah(p.client_budget) }}</span></p>
                        <p v-if="p.status === 'negotiating' && p.owner_offer" class="text-xs text-sky-700 font-semibold mt-0.5">
                            Penawaran owner: {{ formatRupiah(p.owner_offer) }} — perlu tanggapan Anda
                        </p>
                    </div>
                </div>
            </Link>
        </div>

        <div v-else class="text-center bg-white border border-zinc-200 rounded-2xl py-16 px-6">
            <p class="text-zinc-600 text-sm">Anda belum memiliki proposal.</p>
            <Link href="/order/proposals/create" class="inline-block mt-4 text-xs font-bold uppercase tracking-wider text-brand-orange hover:underline">
                Ajukan proposal pertama Anda →
            </Link>
        </div>
    </OrderShell>
</template>

