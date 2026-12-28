<?php

namespace App\Services;

use App\Models\Service;

/**
 * Engine saran keputusan proposal berdasarkan HPP layanan (Parametric Cost Estimation + Cost-Plus Pricing + PPh 2,2%).
 *
 * Per Divisi:
 *   HPP Divisi         = unit x volume x HPP per satuan x pengali spesifikasi
 *   Harga Ideal Netto  = HPP Divisi x (1 + target margin / 100)
 *   PPh 2,2%           = Harga Ideal Netto x (tax_rate / 100)
 *   Harga Ideal + PPh  = Harga Ideal Netto + PPh 2,2%
 *
 * Total Proposal:
 *   Budget Netto (DPP) = Budget Klien / (1 + tax_rate / 100)
 *   Margin Klien (%)   = (Budget Netto - Total HPP) / Total HPP x 100
 *
 * ACC    : margin klien >= target margin (tertimbang)
 * NEGO   : margin klien >= margin minimum (tertimbang), di bawah target
 * REJECT : margin klien <  margin minimum (atau HPP belum dikonfigurasi -> NEGO manual)
 */
class HppAdvisor
{
    public function analyze(
        Service $service,
        int $quantity,
        float $volume,
        string $specLevel,
        float $budget,
        ?float $taxRate = null
    ): array {
        return $this->analyzeItems(
            [['service' => $service, 'quantity' => $quantity, 'volume' => $volume]],
            $specLevel,
            $budget,
            $taxRate
        );
    }

    /**
     * Analisis multi-divisi pekerjaan dalam 1 proposal.
     *
     * @param array<int, array{service: Service, quantity: int, volume: float}> $items
     */
    public function analyzeItems(array $items, string $specLevel, float $budget, ?float $taxRate = null): array
    {
        $multiplier = (float) config("hpp.spec_levels.{$specLevel}.multiplier", 1);
        $taxRate = $taxRate ?? (float) config('hpp.tax_rate', 2.2);

        $totalHpp = 0.0;
        $totalIdeal = 0.0;
        $weightedTargetNumerator = 0.0;
        $weightedMinNumerator = 0.0;
        $analyzedItems = [];
        $hasConfigured = false;

        foreach ($items as $entry) {
            /** @var Service $service */
            $service = $entry['service'];
            $qty = max(1, (int) $entry['quantity']);
            $vol = max(0.01, (float) $entry['volume']);
            $hppPerUnit = (float) $service->hpp_per_unit;
            $target = (float) $service->target_margin;
            $min = (float) $service->min_margin;

            if ($hppPerUnit > 0) {
                $hasConfigured = true;
            }

            $itemHpp = round($qty * $vol * $hppPerUnit * $multiplier, 2);
            $itemIdeal = round($itemHpp * (1 + $target / 100), 2);
            $itemTax = round($itemIdeal * ($taxRate / 100), 2);
            $itemIdealWithTax = round($itemIdeal + $itemTax, 2);

            $totalHpp += $itemHpp;
            $totalIdeal += $itemIdeal;
            $weightedTargetNumerator += ($itemHpp * $target);
            $weightedMinNumerator += ($itemHpp * $min);

            $analyzedItems[] = [
                'service_id' => $service->id,
                'quantity' => $qty,
                'volume' => $vol,
                'unit_label' => $service->unit_label ?: 'm2',
                'hpp_per_unit' => $hppPerUnit,
                'estimated_hpp' => $itemHpp,
                'ideal_price' => $itemIdeal,
                'tax_amount' => $itemTax,
                'ideal_price_with_tax' => $itemIdealWithTax,
            ];
        }

        $totalHpp = round($totalHpp, 2);
        $totalIdeal = round($totalIdeal, 2);
        $taxAmount = round($totalIdeal * ($taxRate / 100), 2);
        $idealPriceWithTax = round($totalIdeal + $taxAmount, 2);

        if (! $hasConfigured || $totalHpp <= 0) {
            return [
                'total_hpp' => 0.0,
                'ideal_price' => 0.0,
                'tax_rate' => $taxRate,
                'tax_amount' => 0.0,
                'ideal_price_with_tax' => 0.0,
                'client_net_budget' => $budget,
                'margin_percent' => 0.0,
                'recommendation' => 'nego',
                'configured' => false,
                'items' => $analyzedItems,
            ];
        }

        $weightedTarget = $weightedTargetNumerator / $totalHpp;
        $weightedMin = $weightedMinNumerator / $totalHpp;

        // Anggaran bersih klien (DPP) setelah memisahkan porsi pajak (mis. PPh 2,2%)
        $clientNetBudget = $taxRate > 0 ? round($budget / (1 + $taxRate / 100), 2) : $budget;
        $margin = round((($clientNetBudget - $totalHpp) / $totalHpp) * 100, 2);

        $recommendation = match (true) {
            $margin >= $weightedTarget => 'acc',
            $margin >= $weightedMin => 'nego',
            default => 'reject',
        };

        return [
            'total_hpp' => $totalHpp,
            'ideal_price' => $totalIdeal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'ideal_price_with_tax' => $idealPriceWithTax,
            'client_net_budget' => $clientNetBudget,
            'margin_percent' => $margin,
            'recommendation' => $recommendation,
            'configured' => true,
            'items' => $analyzedItems,
        ];
    }

    /** Konversi nominal Rupiah ke teks Terbilang Bahasa Indonesia (untuk cetak Rekap RAB). */
    public static function terbilang(float $angka): string
    {
        $angka = (int) round(abs($angka));
        if ($angka === 0) {
            return 'NOL RUPIAH';
        }

        return strtoupper(trim(self::convertWords($angka)) . ' RUPIAH');
    }

    private static function convertWords(int $n): string
    {
        $words = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
            'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
        ];

        return match (true) {
            $n < 12 => $words[$n],
            $n < 20 => self::convertWords($n - 10) . ' Belas',
            $n < 100 => self::convertWords(intdiv($n, 10)) . ' Puluh ' . self::convertWords($n % 10),
            $n < 200 => 'Seratus ' . self::convertWords($n - 100),
            $n < 1000 => self::convertWords(intdiv($n, 100)) . ' Ratus ' . self::convertWords($n % 100),
            $n < 2000 => 'Seribu ' . self::convertWords($n - 1000),
            $n < 1000000 => self::convertWords(intdiv($n, 1000)) . ' Ribu ' . self::convertWords($n % 1000),
            $n < 1000000000 => self::convertWords(intdiv($n, 1000000)) . ' Juta ' . self::convertWords($n % 1000000),
            $n < 1000000000000 => self::convertWords(intdiv($n, 1000000000)) . ' Miliar ' . self::convertWords($n % 1000000000),
            default => self::convertWords(intdiv($n, 1000000000000)) . ' Triliun ' . self::convertWords($n % 1000000000000),
        };
    }

    /** Konversi indeks 1-based ke angka Romawi (I, II, III, IV, V, ...). */
    public static function roman(int $number): string
    {
        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $result = '';
        foreach ($map as $val => $sym) {
            while ($number >= $val) {
                $result .= $sym;
                $number -= $val;
            }
        }

        return $result;
    }
}
