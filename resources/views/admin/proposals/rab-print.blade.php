<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi RAB — {{ $proposal->code }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #18181b;
            background: #f4f4f5;
            margin: 0;
            padding: 24px;
            font-size: 12px;
            line-height: 1.5;
        }
        .toolbar {
            max-width: 960px;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #18181b;
            color: #fff;
            padding: 12px 18px;
            border-radius: 10px;
        }
        .toolbar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: #ea580c; color: #fff; }
        .btn-primary:hover { background: #c2410c; }
        .btn-secondary { background: #3f3f46; color: #fff; }
        .btn-secondary:hover { background: #52525b; }
        .toggle-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            cursor: pointer;
        }
        .sheet {
            max-width: 960px;
            margin: 0 auto;
            background: #fff;
            padding: 36px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #18181b;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .company-name { font-size: 18px; font-weight: 800; letter-spacing: 0.4px; margin: 0; color: #18181b; }
        .company-sub { font-size: 11px; color: #52525b; margin-top: 4px; max-width: 440px; }
        .doc-title { text-align: right; }
        .doc-title h2 { margin: 0; font-size: 16px; font-weight: 800; color: #ea580c; letter-spacing: 0.6px; }
        .doc-title p { margin: 2px 0 0; font-size: 11px; color: #52525b; }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 24px;
            margin-bottom: 20px;
            background: #fafafa;
            border: 1px solid #e4e4e7;
            border-radius: 8px;
            padding: 14px 16px;
        }
        .meta-row { display: flex; gap: 8px; }
        .meta-label { width: 135px; color: #71717a; font-weight: 600; flex-shrink: 0; }
        .meta-val { font-weight: 600; color: #18181b; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d4d4d8; padding: 8px 10px; vertical-align: top; }
        th {
            background: #18181b;
            color: #fff;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: center;
        }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .center { text-align: center; }
        .summary-row td { background: #fafafa; font-weight: 700; }
        .grand-row td { background: #fff7ed; font-weight: 800; font-size: 13px; color: #9a3412; }
        .terbilang-box {
            margin-top: 12px;
            padding: 10px 14px;
            background: #f4f4f5;
            border-left: 4px solid #ea580c;
            font-weight: 700;
            font-style: italic;
        }
        .internal-box {
            margin-top: 22px;
            padding: 16px;
            border: 1px dashed #d97706;
            background: #fffbeb;
            border-radius: 8px;
        }
        .internal-box h3 {
            margin: 0 0 10px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #92400e;
        }
        .internal-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        .stat-card {
            background: #fff;
            border: 1px solid #fde68a;
            border-radius: 6px;
            padding: 8px 10px;
        }
        .stat-card small { display: block; color: #71717a; font-size: 10px; }
        .stat-card strong { display: block; font-size: 13px; margin-top: 2px; }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
        }
        .badge-acc { background: #dcfce7; color: #166534; }
        .badge-nego { background: #fef3c7; color: #92400e; }
        .badge-reject { background: #fee2e2; color: #991b1b; }
        .sign-grid {
            margin-top: 36px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            text-align: center;
        }
        .sign-space { height: 64px; }
        .hidden-internal .internal-only { display: none !important; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
        }
    </style>
</head>
<body>
    @php
        $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    @endphp

    <div class="toolbar">
        <div>
            <strong>Pratinjau Cetak / Export PDF</strong> — Rekapitulasi RAB ({{ $proposal->code }})
        </div>
        <div class="toolbar-actions">
            <label class="toggle-label">
                <input type="checkbox" id="toggleInternal" checked onchange="document.body.classList.toggle('hidden-internal', !this.checked)">
                Tampilkan Analisis HPP Internal
            </label>
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
            <button type="button" class="btn btn-secondary" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <h1 class="company-name">{{ $settings['company_name'] ?? 'PT. HARIQ SAKTI KONSTRUKSINDO' }}</h1>
                <div class="company-sub">
                    {{ $settings['company_address'] ?? 'General Contractor, Design & Build, Civil & MEP Engineering' }}
                    @if (!empty($settings['company_phone']) || !empty($settings['company_email']))
                        <br>Telp: {{ $settings['company_phone'] ?? '-' }} • Email: {{ $settings['company_email'] ?? '-' }}
                    @endif
                </div>
            </div>
            <div class="doc-title">
                <h2>REKAPITULASI RAB</h2>
                <p>No. Proposal: <strong>{{ $proposal->code }}</strong></p>
                <p>Tanggal: {{ $proposal->created_at->format('d F Y') }}</p>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-row"><span class="meta-label">Nama Proyek</span><span class="meta-val">: {{ $proposal->project_name }}</span></div>
            <div class="meta-row"><span class="meta-label">Target Selesai</span><span class="meta-val">: {{ $proposal->deadline?->format('d F Y') ?? '-' }}</span></div>
            <div class="meta-row"><span class="meta-label">Klien / Pemohon</span><span class="meta-val">: {{ $proposal->client?->name ?? '-' }}</span></div>
            <div class="meta-row"><span class="meta-label">Lokasi Proyek</span><span class="meta-val">: {{ $proposal->location ?: '-' }}</span></div>
            <div class="meta-row"><span class="meta-label">Kontak WhatsApp</span><span class="meta-val">: {{ $proposal->phone }}</span></div>
            <div class="meta-row"><span class="meta-label">Kelas Spesifikasi</span><span class="meta-val">: {{ $proposal->specLabel() }}</span></div>
            <div class="meta-row"><span class="meta-label">Pajak Konstruksi</span><span class="meta-val">: {{ $taxLabel }}</span></div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 44px;">NO</th>
                    <th>URAIAN PEKERJAAN (DIVISI)</th>
                    <th style="width: 115px;">VOLUME</th>
                    <th class="internal-only" style="width: 135px;">ESTIMASI HPP</th>
                    <th style="width: 145px;">JUMLAH HARGA</th>
                    <th style="width: 120px;">{{ strtoupper($taxLabel) }}</th>
                    <th style="width: 155px;">JUMLAH HARGA DENGAN {{ strtoupper(explode(' ', $taxLabel)[0]) }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td class="center"><strong>{{ $row['roman'] }}</strong></td>
                        <td>
                            <strong>{{ $row['title'] }}</strong>
                            @if ($row['quantity'] > 1)
                                <div style="font-size: 10px; color: #71717a;">({{ $row['quantity'] }} unit × {{ number_format($row['volume'], 2, ',', '.') }} {{ $row['unit_label'] }})</div>
                            @endif
                        </td>
                        <td class="num">{{ number_format($row['total_volume'], 2, ',', '.') }} {{ $row['unit_label'] }}</td>
                        <td class="num internal-only">{{ $rp($row['estimated_hpp']) }}</td>
                        <td class="num">{{ $rp($row['ideal_price']) }}</td>
                        <td class="num">{{ $rp($row['tax_amount']) }}</td>
                        <td class="num"><strong>{{ $rp($row['ideal_price_with_tax']) }}</strong></td>
                    </tr>
                @endforeach
                <tr class="summary-row">
                    <td colspan="3" class="num">TOTAL HARGA</td>
                    <td class="num internal-only">{{ $rp($proposal->estimated_hpp) }}</td>
                    <td class="num">{{ $rp($proposal->ideal_price) }}</td>
                    <td class="num">{{ $rp($proposal->tax_amount) }}</td>
                    <td class="num">{{ $rp($grandTotalWithTax) }}</td>
                </tr>
                <tr class="grand-row">
                    <td colspan="3" class="num">PEMBULATAN</td>
                    <td class="internal-only"></td>
                    <td colspan="2"></td>
                    <td class="num">{{ $rp($roundedTotal) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="terbilang-box">
            TERBILANG : {{ $terbilang }}
        </div>

        @if ($proposal->notes)
            <div style="margin-top: 14px; font-size: 11px; color: #3f3f46;">
                <strong>Catatan Proyek:</strong><br>
                {!! nl2br(e($proposal->notes)) !!}
            </div>
        @endif

        <div class="internal-box internal-only">
            <h3>Ringkasan Evaluasi Kelayakan HPP (Internal Manajemen — Hilangkan Centang Di Atas Jika Dicetak Untuk Klien)</h3>
            <div class="internal-grid">
                <div class="stat-card">
                    <small>Budget Klien (Inc. Pajak)</small>
                    <strong>{{ $rp($proposal->client_budget) }}</strong>
                </div>
                <div class="stat-card">
                    <small>Budget Netto (DPP)</small>
                    <strong>{{ $rp($clientNetBudget) }}</strong>
                </div>
                <div class="stat-card">
                    <small>Estimasi Laba Kotor (DPP − HPP)</small>
                    <strong>{{ $rp($clientNetBudget - $proposal->estimated_hpp) }} ({{ $proposal->margin_percent }}%)</strong>
                </div>
                <div class="stat-card">
                    <small>Rekomendasi Sistem SPK</small>
                    <strong>
                        @if ($proposal->recommendation === 'acc')
                            <span class="badge badge-acc">LAYAK ACC</span>
                        @elseif ($proposal->recommendation === 'nego')
                            <span class="badge badge-nego">DISARANKAN NEGO</span>
                        @else
                            <span class="badge badge-reject">TIDAK LAYAK / REJECT</span>
                        @endif
                    </strong>
                </div>
            </div>
        </div>

        <div class="sign-grid">
            <div>
                <div>Diajukan Oleh,</div>
                <div class="sign-space"></div>
                <strong>{{ $proposal->client?->name ?? 'Klien' }}</strong>
            </div>
            <div>
                <div>Disetujui / Penawaran Oleh,</div>
                <div class="sign-space"></div>
                <strong>{{ $settings['company_name'] ?? 'PT. Hariq Sakti Konstruksindo' }}</strong>
            </div>
        </div>
    </div>
</body>
</html>
