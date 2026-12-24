<?php

/*
 * Semua hal yang bergantung pada struktur database Anda ada di sini.
 * Setelah dipasang, jalankan "php artisan leaderboard:check" untuk memastikan cocok.
 */
return [
    // Tabel observations
    'user_column'    => 'user_id',     // pemilik observasi
    'status_column'  => 'status',
    'approved_value' => 'verified',    // nilai status setelah disetujui pakar
    'date_column'    => 'verified_at', // kalau kolom ini tidak ada/kosong, dipakai updated_at

    // Relasi di model Observation
    'photos_relation'  => 'photos',
    'species_relation' => 'species',

    // 'photo'       = setiap foto pada observasi yang disetujui dihitung 1
    // 'observation' = setiap observasi yang disetujui dihitung 1 (lebih tahan kecurangan)
    'count_by' => 'photo',

    // "Foto hewan": kategori berikut TIDAK dihitung
    'excluded_categories' => ['tumbuhan', 'flora', 'plant', 'plantae', 'jamur', 'fungi'],
    // Dihitung atau tidak kalau kategori observasi tidak diketahui
    'include_unknown_category' => true,

    'action_key'     => 'verified_animal_photo',
    'default_points' => 10, // poin per foto; setelah itu diubah di tabel point_rules

    'participant_role_id' => 3, // hanya role "user" yang ikut peringkat
    'timezone'            => 'Asia/Jakarta', // batas pergantian bulan (WIB)
    'top_limit'           => 50, // jumlah baris yang ditampilkan
    'winners'             => 3,  // jumlah pemenang berhadiah
];
