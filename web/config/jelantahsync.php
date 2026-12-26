<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi domain JelantahSync
|--------------------------------------------------------------------------
|
| Semua ambang yang di PRD masih ditulis [X] dikumpulkan di sini supaya test
| membaca config, bukan angka hardcode. Nilai bertanda ASUMSI menunggu data
| survei/DISKOP (PRD Bagian 13).
|
*/

return [

    // Flag integrasi hardware (PRD 6.2). Semua fitur HW tetap P2.
    'hardware' => [
        'allow_sources' => ['simulator', 'wokwi', 'physical'],
        'commands_enabled' => env('JS_HW_COMMANDS', false),      // [HW-03]
        'calibration_enabled' => env('JS_HW_CALIBRATION', false), // [HW-02]
        'card_reader_enabled' => env('JS_HW_CARD_READER', false), // [HW-05]
        'ota_enabled' => false,                                   // [HW-04]
    ],

    // Ambang tampilan & mesin (PRD FR-30, 5.9). Isi: hijau < green_max, kuning green_max sampai < yellow_max, merah >= yellow_max.
    'thresholds' => [
        'green_max' => 50,
        'yellow_max' => 80,
        'offline_hours' => 6,
        'density_min' => 0.89, // ASUMSI, dikalibrasi Fase 2
        'density_max' => 0.94, // ASUMSI
        'max_deposit_ml' => 5000,
    ],

    // Poin (FR-51). Nilai final menunggu DISKOP.
    'points' => [
        'per_kg' => (float) env('JS_POINTS_PER_KG', 10),
    ],

    // Tangki utama menurut CAD (Tangki_Utama_60L), tinggi isi 30 cm. Kapasitas final menunggu DISKOP (PRD 13 no. 1).
    'tank' => [
        'capacity_l' => 60,
        'height_cm' => 30,
    ],

    // Kontrak Device API v1 (docs/device-api-v1.yaml, BEKU).
    'device_api' => [
        'max_events' => 50,
        'rate_limit_per_minute' => 60,
        'protocol' => 'esp-node-v1',
    ],

    // Aturan anomali (PRD 5.9).
    'anomaly' => [
        'water_reject_repeat' => 3,
        'water_reject_days' => 7,
        'deposit_outlier_z' => 3,
        'deposit_outlier_min_samples' => 10,
        'drain_min_drop_pct' => 20,
        'level_drop_no_drain_pct' => 15,
        'auth_fail_per_hour' => 5,
    ],

    // Rencana angkut (FR-60). Depot ASUMSI = kantor DISKOP (PRD 13 no. 3).
    'routes' => [
        'depot' => ['lat' => -7.2575, 'lng' => 112.7521],
        'vehicle_capacity_l' => 200,
        'pickup_threshold_pct' => 70,
    ],

    // Laporan bulanan (FR-90). Harga acuan ASUMSI sampai harga offtaker tetap.
    'report' => [
        'price_per_l' => (float) env('JS_REPORT_PRICE_PER_L', 6000),
    ],

    // Layanan analitik internal (PRD 8).
    'analytics' => [
        'base_url' => env('ANALYTICS_URL', 'http://127.0.0.1:8100'),
        'timeout' => 10,
        'horizon_hours' => 168,
        'series_days' => 14,
    ],

    // Waktu disimpan UTC, aturan jam & tampilan WIB (PRD 4.3).
    'timezone' => [
        'display' => 'Asia/Jakarta',
    ],

];
