<?php

namespace App\Services;

use App\Models\Service;

/**
 * Engine sederhana saran keputusan proposal berdasarkan HPP layanan.
 *
 * Total HPP     = unit x volume x HPP per satuan x pengali spesifikasi
 * Harga ideal   = Total HPP x (1 + target margin)
 * Margin klien  = (budget - Total HPP) / Total HPP x 100
 *
 * ACC    : margin klien >= target margin
 * NEGO   : margin klien >= margin minimum  (tapi di bawah target)
 * REJECT : margin klien <  margin minimum  (atau HPP layanan belum diisi -> NEGO manual)
 */
class HppAdvisor
{
    public function analyze(Service $service, int $quantity, float $volume, string $specLevel, float $budget): array
    {
        $hppPerUnit = (float) $service->hpp_per_unit;
        $multiplier = (float) config("hpp.spec_levels.{$specLevel}.multiplier", 1);
        $target = (float) $service->target_margin;
        $min = (float) $service->min_margin;

        // HPP belum dikonfigurasi: tidak bisa dianalisis, serahkan ke owner
        if ($hppPerUnit <= 0) {
            return [
                'total_hpp' => 0,
                'ideal_price' => 0,
                'margin_percent' => 0,
                'recommendation' => 'nego',
                'configured' => false,
            ];
        }

        $totalHpp = round($quantity * $volume * $hppPerUnit * $multiplier, 2);
        $idealPrice = round($totalHpp * (1 + $target / 100), 2);
        $margin = $totalHpp > 0 ? round((($budget - $totalHpp) / $totalHpp) * 100, 2) : 0;

        $recommendation = match (true) {
            $margin >= $target => 'acc',
            $margin >= $min => 'nego',
            default => 'reject',
        };

        return [
            'total_hpp' => $totalHpp,
            'ideal_price' => $idealPrice,
            'margin_percent' => $margin,
            'recommendation' => $recommendation,
            'configured' => true,
        ];
    }
}

