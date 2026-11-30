<?php

namespace Database\Seeders;

use App\Models\ClientAccount;
use App\Models\OrderProposal;
use App\Models\ProposalMessage;
use App\Models\Service;
use App\Services\HppAdvisor;
use Illuminate\Database\Seeder;

class OrderProposalSeeder extends Seeder
{
    /**
     * Seed dummy data acuan proyek & proposal HPP.
     */
    public function run(): void
    {
        $advisor = app(HppAdvisor::class);

        // 1. Siapkan akun klien acuan (berdasarkan klien portofolio proyek yang ada)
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

        // Jika sudah ada akun Google asli milik user (bukan akun seeder), ikutkan 2 proposal ke akun tersebut
        // agar langsung tampil juga saat buka Dashboard Klien (/order/dashboard)
        $realUserClient = ClientAccount::whereNotIn('email', [
            'pengadaan@rssariningsih.co.id',
            'sarpras@stpn.ac.id',
            'teknik.vokasi@undip.ac.id',
        ])->first();

        $proposals = [
            // 1. Acuan Proyek Portofolio 1: Pembangunan Gedung Kuliah Universitas (Rekomendasi: ACC | Status: Disetujui)
            [
                'code' => 'PRP-261114-A001',
                'client' => $realUserClient ?? $clientUndip,
                'phone' => '081127776655',
                'service_slug' => 'desain-dan-bangun-design-and-build',
                'project_name' => 'Pembangunan Gedung Perkuliahan Terpadu 3 Lantai (Univ A)',
                'location' => 'Tembalang, Kota Semarang, Jawa Tengah',
                'quantity' => 1,
                'volume' => 600, // 600 m2
                'spec_level' => 'medium', // Pengali 1.25x -> HPP = 1 x 600 x 4.500.000 x 1.25 = Rp 3.375.000.000
                'client_budget' => 4200000000, // Harga Ideal (+20%) = Rp 4.050.000.000 | Margin Aktual = +24.44% (ACC)
                'owner_offer' => null,
                'final_price' => 4200000000,
                'decided_at' => now()->subDays(2),
                'notes' => 'Pembangunan konstruksi dan perancangan gedung perkuliahan 3 lantai meliputi pekerjaan arsitektur, struktur beton bertulang K-350, dan utilitas dasar.',
                'status' => OrderProposal::STATUS_ACCEPTED,
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 4200000000,
                        'message' => 'Mengajukan proposal proyek baru dengan anggaran awal.',
                    ],
                    [
                        'sender' => 'owner',
                        'offer_amount' => 4200000000,
                        'message' => 'Terima kasih atas pengajuan proposalnya. Berdasarkan evaluasi HPP & spesifikasi Menengah (SNI Komersial), anggaran Rp 4,2 Miliar sudah memenuhi standar kelayakan proyek kami. Proposal kami ACC dan tim engineer akan segera menjadwalkan survei lokasi.',
                    ],
                ],
            ],

            // 2. Acuan Proyek Portofolio 2: Struktur Dinding Penahan RS Sariningsih (Rekomendasi: NEGO | Status: Negosiasi Harga)
            [
                'code' => 'PRP-261114-A002',
                'client' => $realUserClient ?? $clientSariningsih,
                'phone' => '081223344556',
                'service_slug' => 'pekerjaan-sipil-dan-struktur',
                'project_name' => 'Pekerjaan Struktur Dinding Penahan Tanah (Retaining Wall) RS Sariningsih',
                'location' => 'Jl. LLRE Martadinata No. 9, Kota Bandung',
                'quantity' => 2,
                'volume' => 75, // 2 segmen x 75 m3 = 150 m3
                'spec_level' => 'premium', // Pengali 1.50x -> HPP = 2 x 75 x 3.200.000 x 1.50 = Rp 720.000.000
                'client_budget' => 795000000, // Harga Ideal (+18%) = Rp 849.600.000 | Margin Aktual = +10.42% (NEGO)
                'owner_offer' => 835000000,
                'final_price' => null,
                'decided_at' => null,
                'notes' => 'Pekerjaan bekisting sistem, penulangan beton bertulang mutu tinggi K-400, dan pengecoran dinding penahan tanah berpresisi tinggi dengan standar K3 rumah sakit.',
                'status' => OrderProposal::STATUS_NEGOTIATING,
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 795000000,
                        'message' => 'Mengajukan proposal proyek baru dengan anggaran awal.',
                    ],
                    [
                        'sender' => 'owner',
                        'offer_amount' => 835000000,
                        'message' => 'Mengingat lokasi berada di area rumah sakit aktif dengan spesifikasi mutu beton Premium K-400 dan pengamanan K3 ekstra, kami mengajukan penyesuaian harga ke Rp 835.000.000.',
                    ],
                ],
            ],

            // 3. Acuan Proyek Portofolio 3: Instalasi Ground Tank & Biofilter Terpadu (Rekomendasi: ACC | Status: Menunggu Review)
            [
                'code' => 'PRP-261114-A003',
                'client' => $clientUndip,
                'phone' => '081127776655',
                'service_slug' => 'mekanikal-elektrikal-dan-plumbing-mep',
                'project_name' => 'Instalasi Ground Tank Air Bersih & Sistem IPAL Biofilter Terpadu',
                'location' => 'Kampus Vokasi UNDIP, Semarang',
                'quantity' => 2,
                'volume' => 120, // 2 titik x 120 m2 = 240 m2
                'spec_level' => 'standard', // Pengali 1.00x -> HPP = 2 x 120 x 1.200.000 x 1.00 = Rp 288.000.000
                'client_budget' => 360000000, // Harga Ideal (+22%) = Rp 351.360.000 | Margin Aktual = +25.00% (ACC)
                'owner_offer' => null,
                'final_price' => null,
                'decided_at' => null,
                'notes' => 'Penggalian lahan, penempatan tangki biofilter bawah tanah kapasitas 30 m3, instalasi pompa booster otomatis, panel kontrol elektrikal, serta jaringan perpipaan ramah lingkungan.',
                'status' => OrderProposal::STATUS_PENDING,
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 360000000,
                        'message' => 'Mengajukan proposal proyek baru dengan anggaran awal.',
                    ],
                ],
            ],

            // 4. Studi Kasus Renovasi Komersial (Rekomendasi: NEGO | Status: Menunggu Review)
            [
                'code' => 'PRP-261114-A004',
                'client' => $clientSariningsih,
                'phone' => '081223344556',
                'service_slug' => 'renovasi-dan-fit-out-interior',
                'project_name' => 'Renovasi & Fit-Out Ruang Poliklinik Spesialis & Lobby Utama',
                'location' => 'Bandung Wetan, Kota Bandung',
                'quantity' => 4,
                'volume' => 45, // 4 ruangan x 45 m2 = 180 m2
                'spec_level' => 'medium', // Pengali 1.25x -> HPP = 4 x 45 x 2.750.000 x 1.25 = Rp 618.750.000
                'client_budget' => 690000000, // Harga Ideal (+20%) = Rp 742.500.000 | Margin Aktual = +11.52% (NEGO)
                'owner_offer' => null,
                'final_price' => null,
                'decided_at' => null,
                'notes' => 'Perombakan partisi gypsum tahan api, pemasangan lantai vinyl antibakteri standar medis, plafon akustik, serta tata pencahayaan LED hemat energi.',
                'status' => OrderProposal::STATUS_PENDING,
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 690000000,
                        'message' => 'Mengajukan proposal proyek baru dengan anggaran awal.',
                    ],
                ],
            ],

            // 5. Studi Kasus Proyek Infrastruktur di Bawah HPP (Rekomendasi: REJECT | Status: Ditolak)
            [
                'code' => 'PRP-261114-A005',
                'client' => $clientStpn,
                'phone' => '081328889900',
                'service_slug' => 'pekerjaan-infrastruktur',
                'project_name' => 'Perkerasan Jalan Akses Rigid Pavement & Saluran Drainase U-Ditch',
                'location' => 'Gamping, Sleman, DI Yogyakarta',
                'quantity' => 1,
                'volume' => 800, // 800 m2
                'spec_level' => 'standard', // Pengali 1.00x -> HPP = 1 x 800 x 950.000 x 1.00 = Rp 760.000.000
                'client_budget' => 680000000, // Harga Ideal (+18%) = Rp 896.800.000 | Margin Aktual = -10.53% (REJECT / Rugi)
                'owner_offer' => null,
                'final_price' => null,
                'decided_at' => now()->subDay(),
                'notes' => 'Pekerjaan pemadatan sub-base, pengecoran jalan akses beton tebal 20 cm, dan pemasangan saluran drainase beton pracetak U-Ditch sepanjang kawasan parkir.',
                'status' => OrderProposal::STATUS_REJECTED,
                'messages' => [
                    [
                        'sender' => 'client',
                        'offer_amount' => 680000000,
                        'message' => 'Mengajukan proposal proyek baru dengan anggaran awal.',
                    ],
                    [
                        'sender' => 'owner',
                        'offer_amount' => null,
                        'message' => 'Mohon maaf, anggaran Rp 680.000.000 masih berada di bawah estimasi HPP dasar material & alat berat (Rp 760.000.000) untuk luas 800 m2. Silakan ajukan kembali dengan penyesuaian volume atau anggaran.',
                    ],
                ],
            ],
        ];

        foreach ($proposals as $item) {
            $service = Service::where('slug', $item['service_slug'])->first();
            if (! $service) {
                continue;
            }

            $calc = $advisor->analyze(
                $service,
                $item['quantity'],
                (float) $item['volume'],
                $item['spec_level'],
                (float) $item['client_budget'],
            );

            $proposal = OrderProposal::updateOrCreate(
                ['code' => $item['code']],
                [
                    'client_account_id' => $item['client']->id,
                    'service_id' => $service->id,
                    'project_name' => $item['project_name'],
                    'location' => $item['location'],
                    'phone' => $item['phone'],
                    'quantity' => $item['quantity'],
                    'volume' => $item['volume'],
                    'spec_level' => $item['spec_level'],
                    'notes' => $item['notes'],
                    'client_budget' => $item['client_budget'],
                    'estimated_hpp' => $calc['total_hpp'],
                    'ideal_price' => $calc['ideal_price'],
                    'margin_percent' => $calc['margin_percent'],
                    'recommendation' => $calc['recommendation'],
                    'status' => $item['status'],
                    'owner_offer' => $item['owner_offer'],
                    'final_price' => $item['final_price'],
                    'decided_at' => $item['decided_at'],
                ]
            );

            // Bersihkan dan isi ulang pesan negosiasi agar idempotent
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
