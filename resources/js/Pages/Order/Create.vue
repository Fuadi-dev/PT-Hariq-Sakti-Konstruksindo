<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import OrderShell from '@/Components/OrderShell.vue';
import { formatRupiah } from '@/lib/order';

const props = defineProps<{
    company_settings: Record<string, any>;
    client: { name: string; email: string; avatar?: string | null };
    services: { id: number; title: string; unit_label: string }[];
    spec_levels: { value: string; label: string }[];
    pending_limit_reached: boolean;
    max_pending: number;
}>();

const form = useForm({
    service_id: props.services[0]?.id ?? ('' as number | ''),
    project_name: '',
    location: '',
    phone: '',
    quantity: 1,
    volume: 1,
    spec_level: props.spec_levels[0]?.value ?? 'standard',
    client_budget: '' as number | '',
    notes: '',
});

const unitLabel = computed(() => props.services.find((s) => s.id === form.service_id)?.unit_label ?? 'unit');
const totalVolume = computed(() => (Number(form.quantity) || 0) * (Number(form.volume) || 0));

const submit = () => form.post('/order/proposals');

const inputClass =
    'w-full rounded-lg border border-zinc-300 bg-white px-4 py-2.5 text-sm text-zinc-900 focus:border-brand-orange focus:ring-brand-orange';
const labelClass = 'block text-xs font-bold uppercase tracking-wider text-zinc-600 mb-1.5';
</script>

<template>
    <Head title="Ajukan Proposal — PT. Hariq Sakti Konstruksindo" />

    <OrderShell
        :company-settings="company_settings"
        :client="client"
        title="Ajukan Proposal Proyek"
        subtitle="Isi detail proyek Anda. Tim kami akan menganalisis dan memberi tanggapan di dashboard ini."
    >
        <div v-if="pending_limit_reached" class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-5 py-4 text-sm mb-6">
            Anda sudah memiliki {{ max_pending }} proposal yang menunggu peninjauan. Mohon tunggu tanggapan owner sebelum mengajukan proposal baru.
        </div>

        <form @submit.prevent="submit" class="bg-white border border-zinc-200 rounded-2xl shadow-sm p-6 sm:p-8 grid gap-6">
            <div class="grid sm:grid-cols-2 gap-6">
                <div>
                    <label :class="labelClass">Jenis Layanan</label>
                    <select v-model="form.service_id" :class="inputClass">
                        <option v-for="s in services" :key="s.id" :value="s.id">{{ s.title }}</option>
                    </select>
                    <p v-if="form.errors.service_id" class="mt-1 text-xs text-rose-600">{{ form.errors.service_id }}</p>
                </div>
                <div>
                    <label :class="labelClass">Nama Proyek</label>
                    <input v-model="form.project_name" type="text" placeholder="Contoh: Gudang Logistik Cikarang" :class="inputClass" />
                    <p v-if="form.errors.project_name" class="mt-1 text-xs text-rose-600">{{ form.errors.project_name }}</p>
                </div>
                <div>
                    <label :class="labelClass">Lokasi Proyek</label>
                    <input v-model="form.location" type="text" placeholder="Kota / kabupaten" :class="inputClass" />
                    <p v-if="form.errors.location" class="mt-1 text-xs text-rose-600">{{ form.errors.location }}</p>
                </div>
                <div>
                    <label :class="labelClass">Nomor WhatsApp Aktif</label>
                    <input v-model="form.phone" type="tel" placeholder="08xxxxxxxxxx" :class="inputClass" />
                    <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-6">
                <div>
                    <label :class="labelClass">Jumlah Unit</label>
                    <input v-model.number="form.quantity" type="number" min="1" :class="inputClass" />
                    <p v-if="form.errors.quantity" class="mt-1 text-xs text-rose-600">{{ form.errors.quantity }}</p>
                </div>
                <div>
                    <label :class="labelClass">Volume per Unit ({{ unitLabel }})</label>
                    <input v-model.number="form.volume" type="number" min="0.01" step="0.01" :class="inputClass" />
                    <p v-if="form.errors.volume" class="mt-1 text-xs text-rose-600">{{ form.errors.volume }}</p>
                </div>
                <div>
                    <label :class="labelClass">Kelas Spesifikasi</label>
                    <select v-model="form.spec_level" :class="inputClass">
                        <option v-for="l in spec_levels" :key="l.value" :value="l.value">{{ l.label }}</option>
                    </select>
                    <p v-if="form.errors.spec_level" class="mt-1 text-xs text-rose-600">{{ form.errors.spec_level }}</p>
                </div>
            </div>
            <p class="text-xs text-zinc-500 -mt-3">Total volume pekerjaan: <span class="font-bold text-zinc-800">{{ totalVolume.toLocaleString('id-ID') }} {{ unitLabel }}</span></p>

            <div>
                <label :class="labelClass">Budget yang Disediakan (Rp)</label>
                <input v-model.number="form.client_budget" type="number" min="1" placeholder="Contoh: 500000000" :class="inputClass" />
                <p v-if="form.client_budget" class="mt-1 text-xs text-zinc-500">{{ formatRupiah(form.client_budget) }}</p>
                <p v-if="form.errors.client_budget" class="mt-1 text-xs text-rose-600">{{ form.errors.client_budget }}</p>
            </div>

            <div>
                <label :class="labelClass">Catatan / Kebutuhan Tambahan</label>
                <textarea v-model="form.notes" rows="4" placeholder="Jelaskan kebutuhan, jadwal yang diharapkan, dsb." :class="inputClass"></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-xs text-rose-600">{{ form.errors.notes }}</p>
            </div>

            <div class="flex items-center justify-between pt-2">
                <Link href="/order/dashboard" class="text-xs font-bold uppercase tracking-wider text-zinc-500 hover:text-zinc-900">← Batal</Link>
                <button
                    type="submit"
                    :disabled="form.processing || pending_limit_reached"
                    class="px-7 py-3 bg-brand-orange hover:bg-zinc-950 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                >
                    {{ form.processing ? 'Mengirim...' : 'Kirim Proposal' }}
                </button>
            </div>
        </form>
    </OrderShell>
</template>

