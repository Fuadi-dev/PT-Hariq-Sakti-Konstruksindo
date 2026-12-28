<?php

return [
    // Pengali HPP berdasarkan kelas spesifikasi yang dipilih klien
    'spec_levels' => [
        'standard' => ['label' => 'Standar', 'multiplier' => 1.00],
        'medium' => ['label' => 'Menengah', 'multiplier' => 1.25],
        'premium' => ['label' => 'Premium', 'multiplier' => 1.50],
    ],

    // Persentase pajak konstruksi default (PPh 2,2% sesuai format RAB)
    'tax_rate' => 2.2,
    'tax_label' => 'PPh 2,2%',

    // Maksimal proposal berstatus "pending" per akun klien (anti-spam)
    'max_pending_per_client' => 3,
];
