<?php

// Teks tampilan untuk nilai mentah dari database.
return [
    'device' => ['green' => 'Aman', 'yellow' => 'Waspada', 'red' => 'Penuh', 'offline' => 'Offline'],
    'lifecycle' => ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'maintenance' => 'Perawatan'],
    'severity' => ['high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'],
    'anomaly' => [
        'WATER_REJECT_REPEAT' => 'Setoran bercampur air berulang',
        'DEPOSIT_OUTLIER' => 'Volume setoran tidak wajar',
        'LEVEL_DROP_NO_DRAIN' => 'Level turun tanpa pengurasan',
        'DEVICE_OFFLINE' => 'Mesin tidak terhubung',
        'AUTH_FAIL' => 'Autentikasi perangkat gagal',
        'SEQ_GAP' => 'Urutan data terlewat',
        'DRAIN_NO_LEVEL_DROP' => 'Pengurasan tanpa penurunan level',
        'DRAIN_UNAUTHORIZED' => 'Pengurasan tanpa izin',
        'POINT_MISMATCH' => 'Poin mesin dan server berbeda',
        'MANUAL_DRAIN' => 'Pengambilan dicatat manual',
    ],
    'stop' => ['planned' => 'Belum diangkut', 'picked_up' => 'Sudah diangkut'],
    'batch' => ['open' => 'Belum dijual', 'sold' => 'Terjual'],
    'points' => ['deposit' => 'Setoran', 'redemption' => 'Penukaran'],
    'event' => ['deposit' => 'Setoran', 'drain' => 'Pengurasan', 'telemetry' => 'Telemetri'],
    'ingest' => ['accepted' => 'Diterima', 'rejected' => 'Ditolak'],
    'matrix' => ['osrm' => 'jarak jalan (OSRM)', 'haversine' => 'jarak garis lurus', 'mixed' => 'jarak jalan + garis lurus', 'fallback' => 'urutan cadangan lokal'],
    'role' => ['admin' => 'Admin DISKOP', 'operator' => 'Operator SWK', 'collector' => 'Collector'],
];
