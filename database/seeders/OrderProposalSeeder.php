<?php

namespace Database\Seeders;

use App\Models\ClientAccount;
use App\Models\OrderProposal;
use App\Models\ProposalMessage;
use App\Models\Service;
use Illuminate\Database\Seeder;

class OrderProposalSeeder extends Seeder
{
    /**
     * Seed dummy data acuan proyek & proposal HPP (multi-divisi + PPh 2,2%).
     */
    public function run(): void
    {
        $clientSariningsih = ClientAccount::updateOrCreate(
            ['email' => 'pengadaan@rssariningsih.co.id'],
            [
                'google_id' => 'seed-google-sariningsih-001',
                'name' => 'RS Sariningsih Bandung (Tim Sarpras)',
            ]
        );

        $clientStpn = ClientAccount::updateOrCreate(
            ['email' => 'sarpras@stpn.ac.id'],
            [
                'google_id' => 'seed-google-stpn-002',
                'name' => 'STPN Yogyakarta (Bagian Konstruksi)',
            ]
        );

        $clientUndip = ClientAccount::updateOrCreate(
            ['email' => 'teknik.vokasi@undip.ac.id'],
            [
                'google_id' => 'seed-google-undip-003',
                'name' => 'Sekolah Vokasi UNDIP',
            ]
        );

        $realUserClient = ClientAccount::whereNotIn('email', [
            'pengadaan@rssariningsih.co.id',
            'sarpras@stpn.ac.id',
            'teknik.vokasi@undip.ac.id',
        ])->first();

        $services = Service::all()->keyBy('slug');
        $taxRate = (float) config('hpp.tax_rate', 2.2);

        $proposals = [
            // 1. Multi-Divisi Gedung Rumah Sakit 4 Lantai (Acuan RAB RS PKU — Rekomendasi: ACC | Status: Disetujui)
            [
                'code' => 'PRP-261114-A001',
                'client' => $realUserClient ?? $clientSariningsih,
                'phone' => '081223344556',
                'project_name' => 'Pembangunan Gedung Rumah Sakit 4 Lantai + Rooftop (Multi-Divisi)',
                'location' => 'Kutowinangun, Kebumen, Jawa Tengah',
                'spec_level' => 'standard',
                'client_budget' => 64500000000, // ~Rp 64,5 M (Include PPh 2,2% -> DPP ~63,11 M vs HPP ~51,72 M -> Margin ~+22% ACC)
                'owner_offer' => null,
                'final_price' => 64500000000,
                'decided_at' => now()->subDays(2),
                'notes' => 'Pembangunan gedung rumah sakit 4 lantai + rooftop luas ±8.120 m2 mencakup pekerjaan struktur bawah & atas, arsitektur ruang medis (X-Ray/OK), serta utilitas MEP lengkap.',
                'status' => OrderProposal::STATUS_ACCEPTED,
                'items' => [
                    ['slug' => 'pekerjaan-sipil-dan-struktur', 'quantity' => 1, 'volume' => 8120],
                    ['slug' => 'pekerjaan-arsitektur-finishing', 'quantity' => 1, 'volume' => 8120],
                    ['slug' => 'mekanikal-elektrikal-dan-plumbing-mep', 'quantity' => 1, 'volume' => 8120],
                ],
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 64500000000,
                        'message' => 'Mengajukan proposal pembangunan gedung rumah sakit 4 lantai (Struktur, Arsitektur, dan MEP).',
                    ],
                    [
                        'sender' => 'owner',
                        'offer_amount' => 64500000000,
                        'message' => 'Berdasarkan analisis HPP multi-divisi dan pajak PPh 2,2%, anggaran Rp 64,5 Miliar memenuhi target margin ideal perusahaan. Proposal kami ACC.',
                    ],
                ],
            ],

            // 2. Multi-Divisi Gedung Kampus (Acuan RAB Universitas Safin Pati — Rekomendasi: NEGO | Status: Negosiasi Harga)
            [
                'code' => 'PRP-261114-A002',
                'client' => $realUserClient ?? $clientUndip,
                'phone' => '081127776655',
                'project_name' => 'Pembangunan Gedung Kampus Terpadu & Jalan Kawasan',
                'location' => 'Pati, Jawa Tengah',
                'spec_level' => 'standard',
                'client_budget' => 16500000000, // HPP ~14,19 M -> DPP ~16,14 M -> Margin ~+13,7% (NEGO)
                'owner_offer' => 17400000000,
                'final_price' => null,
                'decided_at' => null,
                'notes' => 'Pembangunan gedung kuliah 2.000 m2 (Struktur, Arsitektur, MEP) ditambah perkerasan jalan akses & area parkir 1.500 m2.',
                'status' => OrderProposal::STATUS_NEGOTIATING,
                'items' => [
                    ['slug' => 'pekerjaan-sipil-dan-struktur', 'quantity' => 1, 'volume' => 2000],
                    ['slug' => 'pekerjaan-arsitektur-finishing', 'quantity' => 1, 'volume' => 2000],
                    ['slug' => 'mekanikal-elektrikal-dan-plumbing-mep', 'quantity' => 1, 'volume' => 2000],
                    ['slug' => 'pekerjaan-infrastruktur', 'quantity' => 1, 'volume' => 1500],
                ],
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 16500000000,
                        'message' => 'Mengajukan proposal pembangunan gedung kampus & infrastruktur parkir.',
                    ],
                    [
                        'sender' => 'owner',
                        'offer_amount' => 17400000000,
                        'message' => 'Berdasarkan rekapitulasi 4 divisi pekerjaan termasuk PPh 2,2%, kami mengajukan penyesuaian harga ke Rp 17.400.000.000 agar standar mutu struktur dan MEP tetap optimal.',
                    ],
                ],
            ],

            // 3. Instalasi MEP Ground Tank & Biofilter Terpadu (Rekomendasi: ACC | Status: Menunggu Review)
            [
                'code' => 'PRP-261114-A003',
                'client' => $clientUndip,
                'phone' => '081127776655',
                'project_name' => 'Instalasi Ground Tank Air Bersih & Sistem IPAL Biofilter Terpadu',
                'location' => 'Kampus Vokasi UNDIP, Semarang',
                'spec_level' => 'standard',
                'client_budget' => 610000000, // 2 x 120 x 1.960.000 = 470,4 jt -> DPP 596,87 jt -> Margin +26,88% (ACC)
                'owner_offer' => null,
                'final_price' => null,
                'decided_at' => null,
                'notes' => 'Penggalian lahan, penempatan tangki biofilter bawah tanah kapasitas 30 m3, instalasi pompa booster otomatis, dan panel kontrol elektrikal.',
                'status' => OrderProposal::STATUS_PENDING,
                'items' => [
                    ['slug' => 'mekanikal-elektrikal-dan-plumbing-mep', 'quantity' => 2, 'volume' => 120],
                ],
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 610000000,
                        'message' => 'Mengajukan proposal instalasi MEP ground tank & IPAL biofilter.',
                    ],
                ],
            ],

            // 4. Renovasi & Fit-Out Poliklinik + MEP (Rekomendasi: NEGO | Status: Menunggu Review)
            [
                'code' => 'PRP-261114-A004',
                'client' => $clientSariningsih,
                'phone' => '081223344556',
                'project_name' => 'Renovasi & Fit-Out Ruang Poliklinik Spesialis & Utilitas',
                'location' => 'Bandung Wetan, Kota Bandung',
                'spec_level' => 'medium',
                'client_budget' => 1210000000, // HPP = (180*2.75jt + 180*1.96jt)*1.25 = 1.059,75 jt -> DPP 1.183,95 jt -> Margin +11,72% (NEGO)
                'owner_offer' => null,
                'final_price' => null,
                'decided_at' => null,
                'notes' => 'Perombakan partisi gypsum tahan api, lantai vinyl antibakteri medis, plafon akustik, dan penyesuaian instalasi tata udara/listrik ruang poliklinik.',
                'status' => OrderProposal::STATUS_PENDING,
                'items' => [
                    ['slug' => 'renovasi-dan-fit-out-interior', 'quantity' => 4, 'volume' => 45],
                    ['slug' => 'mekanikal-elektrikal-dan-plumbing-mep', 'quantity' => 4, 'volume' => 45],
                ],
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 1210000000,
                        'message' => 'Mengajukan proposal renovasi 4 ruang poliklinik beserta utilitas MEP.',
                    ],
                ],
            ],

            // 5. Proyek Infrastruktur di Bawah HPP (Rekomendasi: REJECT | Status: Ditolak)
            [
                'code' => 'PRP-261114-A005',
                'client' => $clientStpn,
                'phone' => '081328889900',
                'project_name' => 'Perkerasan Jalan Akses Rigid Pavement & Saluran Drainase U-Ditch',
                'location' => 'Gamping, Sleman, DI Yogyakarta',
                'spec_level' => 'standard',
                'client_budget' => 680000000, // HPP = 800 x 950.000 = 760 jt -> DPP 665,36 jt -> Margin -12,45% (REJECT)
                'owner_offer' => null,
                'final_price' => null,
                'decided_at' => now()->subDay(),
                'notes' => 'Pekerjaan pemadatan sub-base, pengecoran jalan akses beton tebal 20 cm, dan pemasangan saluran drainase beton pracetak U-Ditch.',
                'status' => OrderProposal::STATUS_REJECTED,
                'items' => [
                    ['slug' => 'pekerjaan-infrastruktur', 'quantity' => 1, 'volume' => 800],
                ],
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 680000000,
                        'message' => 'Mengajukan proposal perkerasan jalan akses & saluran drainase.',
                    ],
                    [
                        'sender' => 'owner',
                        'offer_amount' => null,
                        'message' => 'Mohon maaf, anggaran Rp 680.000.000 (DPP Rp 665,36 Juta setelah PPh 2,2%) masih berada di bawah estimasi HPP dasar Rp 760.000.000 untuk luas 800 m2.',
                    ],
                ],
            ],
        ];

        foreach ($proposals as $item) {
            $rawItems = [];
            foreach ($item['items'] as $row) {
                $svc = $services[$row['slug']] ?? null;
                if ($svc) {
                    $rawItems[] = [
                        'service' => $svc,
                        'quantity' => $row['quantity'],
                        'volume' => (float) $row['volume'],
                    ];
                }
            }

            if (empty($rawItems)) {
                continue;
            }

            $proposal = OrderProposal::firstOrNew(['code' => $item['code']]);
            $proposal->fill([
                'client_account_id' => $item['client']->id,
                'service_id' => $rawItems[0]['service']->id,
                'project_name' => $item['project_name'],
                'location' => $item['location'],
                'phone' => $item['phone'],
                'quantity' => (int) collect($rawItems)->sum('quantity'),
                'volume' => (float) collect($rawItems)->sum(fn ($i) => $i['quantity'] * $i['volume']),
                'spec_level' => $item['spec_level'],
                'notes' => $item['notes'],
                'client_budget' => $item['client_budget'],
                'tax_rate' => $taxRate,
                'status' => $item['status'],
                'owner_offer' => $item['owner_offer'],
                'final_price' => $item['final_price'],
                'decided_at' => $item['decided_at'],
            ]);

            $result = $proposal->reanalyze($rawItems);
            $proposal->save();

            $proposal->items()->delete();
            foreach ($result['items'] as $analyzedItem) {
                $proposal->items()->create($analyzedItem);
            }

            $proposal->messages()->delete();
            foreach ($item['messages'] as $msg) {
                ProposalMessage::create([
                    'order_proposal_id' => $proposal->id,
                    'sender' => $msg['sender'],
                    'offer_amount' => $msg['offer_amount'],
                    'message' => $msg['message'],
                ]);
            }
        }
    }
}
