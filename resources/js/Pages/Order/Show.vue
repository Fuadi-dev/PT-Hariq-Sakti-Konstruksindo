<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import OrderShell from '@/Components/OrderShell.vue';
import { formatRupiah, statusClass } from '@/lib/order';

interface Message {
    id: number;
    sender: 'client' | 'owner';
    message: string | null;
    offer_amount: number | null;
    created_at: string;
}

interface ProposalItem {
    id: number;
    service: string;
    quantity: number;
    volume: number;
    unit_label: string;
}

interface ProposalDetail {
    code: string;
    project_name: string;
    deadline: string | null;
    service: string | null;
    client_budget: number;
    owner_offer: number | null;
    final_price: number | null;
    status: string;
    status_label: string;
    created_at: string;
    location: string | null;
    phone: string;
    quantity: number;
    volume: number;
    unit_label: string;
    spec_label: string;
    notes: string | null;
    rab_original_name: string | null;
    rab_download_url: string | null;
    items: ProposalItem[];
    messages: Message[];
}

const props = defineProps<{
    company_settings: Record<string, any>;
    client: { name: string; email: string; avatar?: string | null };
    proposal: ProposalDetail;
    flash_success?: string | null;
}>();

const counterForm = useForm({
    client_budget: '' as number | '',
    message: '',
});

const accept = () => {
    if (confirm('Setujui penawaran owner sebesar ' + formatRupiah(props.proposal.owner_offer) + '?')) {
        router.post(`/order/proposals/${props.proposal.code}/accept`, {}, { preserveScroll: true });
    }
};

const sendCounter = () =>
    counterForm.post(`/order/proposals/${props.proposal.code}/counter`, {
        preserveScroll: true,
        onSuccess: () => counterForm.reset(),
    });

const inputClass =
    'w-full rounded-lg border border-zinc-300 bg-white px-4 py-2.5 text-sm text-zinc-900 focus:border-brand-orange focus:ring-brand-orange';
</script>

<template>
    <Head :title="`${proposal.code} — Proposal Order`" />

    <OrderShell
        :company-settings="company_settings"
        :client="client"
        :title="proposal.project_name"
        :subtitle="`${proposal.code} • diajukan ${proposal.created_at}`"
    >
        <Link href="/order/dashboard" class="text-xs font-bold uppercase tracking-wider text-zinc-500 hover:text-zinc-900">← Kembali ke Dashboard</Link>

        <div v-if="flash_success" class="mt-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-5 py-3 text-sm">
            {{ flash_success }}
        </div>

        <div class="grid lg:grid-cols-3 gap-6 mt-6">
            <div class="lg:col-span-2 grid gap-6">
                <!-- Status -->
                <div class="bg-white border border-zinc-200 rounded-2xl p-6">
                    <div class="flex items-center justify-between flex-wrap gap-3">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-zinc-600">Status Proposal</h2>
                        <span class="px-3 py-1 rounded-full border text-[11px] font-bold uppercase tracking-wider" :class="statusClass(proposal.status)">
                            {{ proposal.status_label }}
                        </span>
                    </div>

                    <p v-if="proposal.status === 'pending'" class="text-sm text-zinc-600 mt-4 leading-relaxed">
                        Proposal Anda sedang ditinjau tim kami. Tanggapan akan muncul di halaman ini.
                    </p>
                    <p v-else-if="proposal.status === 'accepted'" class="text-sm text-emerald-700 mt-4 leading-relaxed">
                        Proposal disetujui dengan harga final <span class="font-bold">{{ formatRupiah(proposal.final_price) }}</span>. Tim kami akan menghubungi Anda melalui WhatsApp ({{ proposal.phone }}) untuk langkah selanjutnya.
                    </p>
                    <p v-else-if="proposal.status === 'rejected'" class="text-sm text-rose-700 mt-4 leading-relaxed">
                        Mohon maaf, proposal ini belum dapat kami terima. Lihat alasan pada riwayat pesan di bawah, Anda dapat mengajukan proposal baru dengan penyesuaian.
                    </p>
                </div>

                <!-- Negosiasi -->
                <div v-if="proposal.status === 'negotiating'" class="bg-sky-50 border border-sky-200 rounded-2xl p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-sky-800">Penawaran dari Owner</h2>
                    <div class="mt-3 grid sm:grid-cols-2 gap-4 text-sm">
                        <div class="bg-white rounded-lg border border-sky-100 p-4">
                            <p class="text-xs text-zinc-500">Budget Anda</p>
                            <p class="font-display font-bold text-lg text-zinc-900">{{ formatRupiah(proposal.client_budget) }}</p>
                        </div>
                        <div class="bg-white rounded-lg border border-sky-200 p-4">
                            <p class="text-xs text-sky-700">Penawaran Owner</p>
                            <p class="font-display font-bold text-lg text-sky-900">{{ formatRupiah(proposal.owner_offer) }}</p>
                        </div>
                    </div>

                    <button
                        @click="accept"
                        class="mt-5 w-full sm:w-auto px-6 py-3 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                    >
                        Setujui Penawaran Owner
                    </button>

                    <form @submit.prevent="sendCounter" class="mt-6 pt-6 border-t border-sky-200 grid gap-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-zinc-600">Atau ajukan nego balik</p>
                        <input v-model.number="counterForm.client_budget" type="number" min="1" placeholder="Budget baru (Rp)" :class="inputClass" />
                        <p v-if="counterForm.errors.client_budget" class="text-xs text-rose-600">{{ counterForm.errors.client_budget }}</p>
                        <textarea v-model="counterForm.message" rows="3" placeholder="Pesan untuk owner (opsional)" :class="inputClass"></textarea>
                        <button
                            type="submit"
                            :disabled="counterForm.processing"
                            class="justify-self-start px-6 py-2.5 bg-zinc-950 hover:bg-brand-orange disabled:opacity-50 text-white text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                        >
                            Kirim Nego Balik
                        </button>
                    </form>
                </div>

                <!-- Riwayat -->
                <div class="bg-white border border-zinc-200 rounded-2xl p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-zinc-600 mb-4">Riwayat Pesan & Negosiasi</h2>
                    <div v-if="proposal.messages.length" class="grid gap-3">
                        <div
                            v-for="m in proposal.messages"
                            :key="m.id"
                            class="rounded-xl border px-4 py-3 text-sm"
                            :class="m.sender === 'owner' ? 'bg-orange-50/60 border-orange-200' : 'bg-zinc-50 border-zinc-200'"
                        >
                            <div class="flex items-center justify-between text-[11px] font-mono text-zinc-500">
                                <span class="font-bold uppercase" :class="m.sender === 'owner' ? 'text-brand-orange' : 'text-zinc-700'">
                                    {{ m.sender === 'owner' ? 'Owner' : 'Anda' }}
                                </span>
                                <span>{{ m.created_at }}</span>
                            </div>
                            <p v-if="m.offer_amount" class="font-bold text-zinc-900 mt-1">{{ formatRupiah(m.offer_amount) }}</p>
                            <p v-if="m.message" class="text-zinc-700 mt-1 whitespace-pre-line">{{ m.message }}</p>
                        </div>
                    </div>
                    <p v-else class="text-sm text-zinc-500">Belum ada pesan.</p>
                </div>
            </div>

            <!-- Ringkasan -->
            <aside class="bg-white border border-zinc-200 rounded-2xl p-6 h-fit">
                <h2 class="text-sm font-bold uppercase tracking-wider text-zinc-600 mb-4">Ringkasan Proposal</h2>
                <dl class="grid gap-3 text-sm">
                    <div>
                        <dt class="text-xs text-zinc-500">Lingkup / Divisi Pekerjaan</dt>
                        <dd v-if="proposal.items && proposal.items.length" class="mt-1.5 grid gap-2">
                            <div
                                v-for="(item, idx) in proposal.items"
                                :key="item.id"
                                class="rounded-lg bg-zinc-50 border border-zinc-200 px-3 py-2"
                            >
                                <p class="font-semibold text-zinc-900 text-xs">{{ idx + 1 }}. {{ item.service }}</p>
                                <p class="text-[11px] text-zinc-500 mt-0.5">
                                    {{ item.quantity }} unit × {{ Number(item.volume).toLocaleString('id-ID') }} {{ item.unit_label }}
                                    = <strong>{{ (item.quantity * Number(item.volume)).toLocaleString('id-ID') }} {{ item.unit_label }}</strong>
                                </p>
                            </div>
                        </dd>
                        <dd v-else class="font-semibold text-zinc-900">
                            {{ proposal.service }} ({{ proposal.quantity }} × {{ proposal.volume }} {{ proposal.unit_label }})
                        </dd>
                    </div>
                    <div><dt class="text-xs text-zinc-500">Lokasi</dt><dd class="font-semibold text-zinc-900">{{ proposal.location || '-' }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Target Selesai</dt><dd class="font-semibold text-zinc-900">{{ proposal.deadline || 'Belum ditentukan' }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Spesifikasi</dt><dd class="font-semibold text-zinc-900">{{ proposal.spec_label }}</dd></div>
                    <div><dt class="text-xs text-zinc-500">Budget Saat Ini (Inc. Pajak)</dt><dd class="font-semibold text-zinc-900">{{ formatRupiah(proposal.client_budget) }}</dd></div>
                    <div v-if="proposal.rab_download_url">
                        <dt class="text-xs text-zinc-500">Lampiran File RAB / BoQ</dt>
                        <dd class="mt-1">
                            <a
                                :href="proposal.rab_download_url"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-orange hover:underline"
                            >
                                ↓ {{ proposal.rab_original_name || 'Unduh File RAB' }}
                            </a>
                        </dd>
                    </div>
                    <div v-if="proposal.notes"><dt class="text-xs text-zinc-500">Catatan</dt><dd class="text-zinc-700 whitespace-pre-line">{{ proposal.notes }}</dd></div>
                </dl>
            </aside>
        </div>
    </OrderShell>
</template>
