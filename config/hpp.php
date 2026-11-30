<?php

return [
    // Pengali HPP berdasarkan kelas spesifikasi yang dipilih klien
    'spec_levels' => [
        'standard' => ['label' => 'Standar', 'multiplier' => 1.00],
        'medium' => ['label' => 'Menengah', 'multiplier' => 1.25],
        'premium' => ['label' => 'Premium', 'multiplier' => 1.50],
    ],

    // Maksimal proposal berstatus "pending" per akun klien (anti-spam)
    'max_pending_per_client' => 3,
];

