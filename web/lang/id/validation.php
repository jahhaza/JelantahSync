<?php

// Hanya aturan yang dipakai aplikasi; aturan lain jatuh ke bahasa Inggris bawaan Laravel.
return [
    'after' => ':Attribute bukan tanggal yang benar.',
    'before' => ':Attribute bukan tanggal yang benar.',
    'between' => ['numeric' => ':Attribute harus antara :min dan :max.'],
    'boolean' => ':Attribute harus ya atau tidak.',
    'confirmed' => 'Isian ulang :attribute tidak sama.',
    'current_password' => 'Kata sandi salah.',
    'date' => ':Attribute bukan tanggal yang benar.',
    'date_format' => ':Attribute bukan tanggal yang benar.',
    'email' => ':Attribute harus berupa alamat email.',
    'exists' => ':Attribute yang dipilih tidak ditemukan.',
    'in' => ':Attribute yang dipilih tidak tersedia.',
    'integer' => ':Attribute harus bilangan bulat.',
    'lowercase' => ':Attribute harus huruf kecil.',
    'max' => ['numeric' => ':Attribute paling besar :max.', 'string' => ':Attribute paling panjang :max karakter.'],
    'min' => ['numeric' => ':Attribute paling kecil :min.', 'string' => ':Attribute minimal :min karakter.'],
    'numeric' => ':Attribute harus berupa angka.',
    'regex' => 'Format :attribute tidak benar. Ikuti contohnya.',
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute sudah dipakai.',

    'attributes' => [
        'active_stalls' => 'lapak aktif', 'address' => 'alamat', 'code' => 'kode', 'collector_id' => 'collector', 'current_password' => 'kata sandi sekarang',
        'district' => 'kecamatan', 'email' => 'email', 'form.email' => 'email', 'form.password' => 'kata sandi', 'password' => 'kata sandi', 'firmware_version' => 'versi firmware', 'food_type' => 'jenis makanan',
        'holder_type' => 'pemegang kartu', 'lat' => 'latitude', 'lng' => 'longitude', 'month' => 'bulan', 'name' => 'nama', 'notes' => 'catatan', 'offtakerId' => 'offtaker',
        'open_hours' => 'jam buka', 'points' => 'jumlah poin', 'price_per_l' => 'harga per liter', 'pricePerL' => 'harga per liter', 'protocol' => 'protokol', 'ref' => 'ref penukaran',
        'signal_quality' => 'kualitas sinyal', 'data_source' => 'sumber data', 'soldAt' => 'tanggal jual', 'docNo' => 'nomor dokumen', 'source' => 'sumber data', 'stall_no' => 'nomor lapak',
        'swk_id' => 'SWK', 'tank_capacity_l' => 'kapasitas tangki', 'tank_height_cm' => 'tinggi tangki', 'uid' => 'UID', 'vendor_id' => 'pedagang',
    ],
];
