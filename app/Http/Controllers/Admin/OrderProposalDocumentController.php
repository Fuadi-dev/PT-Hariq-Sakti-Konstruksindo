<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderProposal;
use App\Models\Setting;
use App\Services\HppAdvisor;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderProposalDocumentController extends Controller
{
    public function printRab(OrderProposal $proposal): View
    {
        $proposal->load(['client', 'service', 'items.service']);

        $settings = Setting::pluck('value', 'key');
        $taxRate = (float) ($proposal->tax_rate ?? config('hpp.tax_rate', 2.2));
        $taxLabel = 'PPh ' . str_replace('.', ',', rtrim(rtrim(number_format($taxRate, 2, '.', ''), '0'), '.')) . '%';

        // Jika proposal lama belum punya items, buat 1 baris virtual dari layanan utamanya
        $rows = $proposal->items->isNotEmpty()
            ? $proposal->items->values()->map(fn ($item, $idx) => [
                'roman' => HppAdvisor::roman($idx + 1),
                'title' => strtoupper($item->service?->title ?? 'PEKERJAAN UTAMA'),
                'quantity' => $item->quantity,
                'volume' => $item->volume,
                'total_volume' => $item->quantity * $item->volume,
                'unit_label' => $item->unit_label ?: ($item->service?->unit_label ?: 'm2'),
                'estimated_hpp' => (float) $item->estimated_hpp,
                'ideal_price' => (float) $item->ideal_price,
                'tax_amount' => (float) $item->tax_amount,
                'ideal_price_with_tax' => (float) $item->ideal_price_with_tax,
            ])
            : collect([[
                'roman' => 'I',
                'title' => strtoupper($proposal->service?->title ?? 'PEKERJAAN UTAMA'),
                'quantity' => $proposal->quantity,
                'volume' => $proposal->volume,
                'total_volume' => $proposal->quantity * $proposal->volume,
                'unit_label' => $proposal->service?->unit_label ?: 'm2',
                'estimated_hpp' => (float) $proposal->estimated_hpp,
                'ideal_price' => (float) $proposal->ideal_price,
                'tax_amount' => (float) $proposal->tax_amount,
                'ideal_price_with_tax' => (float) $proposal->ideal_price_with_tax,
            ]]);

        $grandTotalWithTax = (float) ($proposal->ideal_price_with_tax ?: ($proposal->ideal_price + $proposal->tax_amount));
        // Pembulatan ke kelipatan Rp 100.000 terdekat (standar RAB proyek)
        $roundedTotal = $grandTotalWithTax >= 1000000
            ? round($grandTotalWithTax, -5)
            : round($grandTotalWithTax, -3);

        $clientNetBudget = $taxRate > 0
            ? round($proposal->client_budget / (1 + $taxRate / 100), 2)
            : (float) $proposal->client_budget;

        return view('admin.proposals.rab-print', [
            'proposal' => $proposal,
            'settings' => $settings,
            'rows' => $rows,
            'taxRate' => $taxRate,
            'taxLabel' => $taxLabel,
            'grandTotalWithTax' => $grandTotalWithTax,
            'roundedTotal' => $roundedTotal,
            'terbilang' => HppAdvisor::terbilang($roundedTotal),
            'clientNetBudget' => $clientNetBudget,
        ]);
    }

    public function downloadRab(OrderProposal $proposal): StreamedResponse
    {
        abort_unless($proposal->rab_attachment && Storage::disk('public')->exists($proposal->rab_attachment), 404);

        return Storage::disk('public')->download(
            $proposal->rab_attachment,
            $proposal->rab_original_name ?: basename($proposal->rab_attachment)
        );
    }
}
