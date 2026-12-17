<?php

use App\Models\Observation;

/*
|--------------------------------------------------------------------------
| TEMUAN: halaman yang komponen Inertia-nya tidak ada = HTTP 500
|--------------------------------------------------------------------------
| Sebelum `public/hot` dihapus, Vite berjalan dalam mode dev sehingga
| pencarian berkas di manifest tidak dilakukan dan kerusakan ini tersembunyi.
| Test di bawah mengunci kondisi sekarang sebagai bukti temuan; hapus atau
| ubah setelah halaman komponennya dibuat.
*/

test('TEMUAN: halaman daftar observasi, detail observasi, dan statistik pakar mengembalikan HTTP 500', function () {
    $warga = citizenUser();
    $pakar = expertUser();
    $observation = Observation::factory()->pending()->create(['user_id' => $warga->id]);

    // ObservationController@index -> komponen 'user/observasi' tidak ada
    $this->actingAs($warga)->get('/user/observasi')->assertStatus(500);

    // ObservationController@show -> komponen 'User/Observation/Show' tidak ada
    $this->actingAs($warga)->get("/user/observasi/{$observation->id}")->assertStatus(500);

    // Route /expert/statistik -> komponen 'expert/statistics/index' tidak ada
    $this->actingAs($pakar)->get('/expert/statistik')->assertStatus(500);
});
