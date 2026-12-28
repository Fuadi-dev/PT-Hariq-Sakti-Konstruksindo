<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import OrderShell from '@/Components/OrderShell.vue';
import { formatRupiah } from '@/lib/order';

interface DivisionRow {
    service_id: number | '';
    quantity: number;
    volume: number;
}

const props = defineProps<{
    company_settings: Record<string, any>;
    client: { name: string; email: string; avatar?: string | null };
    services: { id: number; title: string; unit_label: string }[];
    spec_levels: { value: string; label: string }[];
    tax_label: string;
    pending_limit_reached: boolean;
    max_pending: number;
}>();

const form = useForm({
    project_name: '',
    deadline: '',
    location: '',
    phone: '',
    spec_level: props.spec_levels[0]?.value ?? 'standard',
    client_budget: '' as number | '',
    notes: '',
    rab_file: null as File | null,
    items: [
        {
            service_id: props.services[0]?.id ?? '',
            quantity: 1,
            volume: 100,
        },
    ] as DivisionRow[],
});

const fileInputRef = ref<HTMLInputElement | null>(null);

const getUnitLabel = (serviceId: number | '') =>
    props.services.find((s) => s.id === serviceId)?.unit_label ?? 'unit';

const addDivision = () => {
    const usedIds = new Set(form.items.map((i) => i.service_id));
    const nextService = props.services.find((s) => !usedIds.has(s.id)) ?? props.services[0];
    form.items.push({
        service_id: nextService?.id ?? '',
        quantity: 1,
        volume: 100,
    });
};

const removeDivision = (index: number) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const onFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.rab_file = target.files?.[0] ?? null;
};

const clearFile = () => {
    form.rab_file = null;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const submit = () =>
    form.post('/order/proposals', {
        forceFormData: true,
    });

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
        subtitle="Pilih satu atau beberapa divisi pekerjaan sesuai lingkup proyek Anda. Anda juga dapat melampirkan file RAB/BoQ."
    >
        <div v-if="pending_limit_reached" class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-5 py-4 text-sm mb-6">
            Anda sudah memiliki {{ max_pending }} proposal yang menunggu peninjauan. Mohon tunggu tanggapan owner sebelum mengajukan proposal baru.
        </div>

        <form @submit.prevent="submit" class="bg-white border border-zinc-200 rounded-2xl shadow-sm p-6 sm:p-8 grid gap-6">
            <!-- Informasi Umum Proyek -->
            <div class="grid sm:grid-cols-2 gap-6">
                <div>
                    <label :class="labelClass">Nama Proyek</label>
                    <input v-model="form.project_name" type="text" placeholder="Contoh: Pembangunan Gedung RS 4 Lantai" :class="inputClass" />
                    <p v-if="form.errors.project_name" class="mt-1 text-xs text-rose-600">{{ form.errors.project_name }}</p>
                </div>
                <div>
                    <label :class="labelClass">Lokasi Proyek</label>
                    <input v-model="form.location" type="text" placeholder="Kota / kabupaten" :class="inputClass" />
                    <p v-if="form.errors.location" class="mt-1 text-xs text-rose-600">{{ form.errors.location }}</p>
                </div>
                <div>
                    <label :class="labelClass">Target Tanggal Selesai (Opsional)</label>
                    <input v-model="form.deadline" type="date" :class="inputClass" />
                    <p class="mt-1 text-[11px] text-zinc-500">Pilih tanggal rencana proyek selesai, jika sudah ditentukan.</p>
                    <p v-if="form.errors.deadline" class="mt-1 text-xs text-rose-600">{{ form.errors.deadline }}</p>
                </div>
                <div>
                    <label :class="labelClass">Nomor WhatsApp Aktif</label>
                    <input v-model="form.phone" type="tel" placeholder="08xxxxxxxxxx" :class="inputClass" />
                    <p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p>
                </div>
                <div>
                    <label :class="labelClass">Kelas Spesifikasi Material</label>
                    <select v-model="form.spec_level" :class="inputClass">
                        <option v-for="l in spec_levels" :key="l.value" :value="l.value">{{ l.label }}</option>
                    </select>
                    <p v-if="form.errors.spec_level" class="mt-1 text-xs text-rose-600">{{ form.errors.spec_level }}</p>
                </div>
            </div>

            <!-- Multi-Divisi Pekerjaan (Rekapitulasi RAB) -->
            <div class="border-t border-zinc-200 pt-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-zinc-800">Lingkup / Divisi Pekerjaan (RAB)</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Tambahkan lebih dari satu divisi jika proyek mencakup beberapa jenis pekerjaan sekaligus (mis. Struktur + Arsitektur + MEP).</p>
                    </div>
                    <button
                        type="button"
                        @click="addDivision"
                        class="self-start sm:self-auto px-4 py-2 bg-zinc-900 hover:bg-brand-orange text-white text-xs font-bold uppercase tracking-wider rounded-lg transition-colors"
                    >
                        + Tambah Divisi
                    </button>
                </div>

                <p v-if="form.errors.items" class="mb-3 text-xs text-rose-600">{{ form.errors.items }}</p>

                <div class="grid gap-4">
                    <div
                        v-for="(item, idx) in form.items"
                        :key="idx"
                        class="rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 grid gap-4"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-brand-orange">Divisi #{{ idx + 1 }}</span>
                            <button
                                v-if="form.items.length > 1"
                                type="button"
                                @click="removeDivision(idx)"
                                class="text-xs font-semibold text-rose-600 hover:underline"
                            >
                                Hapus Divisi
                            </button>
                        </div>

                        <div class="grid sm:grid-cols-12 gap-4">
                            <div class="sm:col-span-6">
                                <label :class="labelClass">Jenis Layanan / Divisi</label>
                                <select v-model="item.service_id" :class="inputClass">
                                    <option v-for="s in services" :key="s.id" :value="s.id">{{ s.title }}</option>
                                </select>
                                <p v-if="(form.errors as any)[`items.${idx}.service_id`]" class="mt-1 text-xs text-rose-600">
                                    {{ (form.errors as any)[`items.${idx}.service_id`] }}
                                </p>
                            </div>
                            <div class="sm:col-span-3">
                                <label :class="labelClass">Jumlah Unit</label>
                                <input v-model.number="item.quantity" type="number" min="1" :class="inputClass" />
                                <p v-if="(form.errors as any)[`items.${idx}.quantity`]" class="mt-1 text-xs text-rose-600">
                                    {{ (form.errors as any)[`items.${idx}.quantity`] }}
                                </p>
                            </div>
                            <div class="sm:col-span-3">
                                <label :class="labelClass">Volume / Unit ({{ getUnitLabel(item.service_id) }})</label>
                                <input v-model.number="item.volume" type="number" min="0.01" step="0.01" :class="inputClass" />
                                <p v-if="(form.errors as any)[`items.${idx}.volume`]" class="mt-1 text-xs text-rose-600">
                                    {{ (form.errors as any)[`items.${idx}.volume`] }}
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-zinc-500">
                            Total volume divisi:
                            <span class="font-bold text-zinc-800">
                                {{ ((Number(item.quantity) || 0) * (Number(item.volume) || 0)).toLocaleString('id-ID') }}
                                {{ getUnitLabel(item.service_id) }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Budget & Lampiran RAB -->
            <div class="grid sm:grid-cols-2 gap-6 border-t border-zinc-200 pt-6">
                <div>
                    <label :class="labelClass">Budget yang Disediakan (Rp — Termasuk {{ tax_label }})</label>
                    <input v-model.number="form.client_budget" type="number" min="1" placeholder="Contoh: 5000000000" :class="inputClass" />
                    <p v-if="form.client_budget" class="mt-1 text-xs font-semibold text-zinc-600">{{ formatRupiah(form.client_budget) }}</p>
                    <p v-if="form.errors.client_budget" class="mt-1 text-xs text-rose-600">{{ form.errors.client_budget }}</p>
                </div>

                <div>
                    <label :class="labelClass">Lampiran File RAB / BoQ (Opsional)</label>
                    <input
                        ref="fileInputRef"
                        type="file"
                        accept=".xlsx,.xls,.csv,.pdf"
                        @change="onFileChange"
                        class="block w-full text-xs text-zinc-600 file:mr-3 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:uppercase file:tracking-wider file:bg-zinc-100 file:text-zinc-800 hover:file:bg-zinc-200 border border-zinc-300 rounded-lg bg-white"
                    />
                    <div v-if="form.rab_file" class="mt-1.5 flex items-center justify-between text-xs text-emerald-700">
                        <span class="truncate">{{ form.rab_file.name }}</span>
                        <button type="button" @click="clearFile" class="text-rose-600 font-semibold ml-2 hover:underline">Hapus</button>
                    </div>
                    <p v-else class="mt-1 text-[11px] text-zinc-500">Format: Excel (.xlsx, .xls), CSV, atau PDF (maks. 10 MB).</p>
                    <p v-if="form.errors.rab_file" class="mt-1 text-xs text-rose-600">{{ form.errors.rab_file }}</p>
                </div>
            </div>

            <div>
                <label :class="labelClass">Catatan / Kebutuhan Tambahan</label>
                <textarea v-model="form.notes" rows="4" placeholder="Jelaskan kebutuhan teknis, jumlah lantai, target jadwal pengerjaan, dsb." :class="inputClass"></textarea>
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
