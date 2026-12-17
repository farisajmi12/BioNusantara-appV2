<?php

use App\Models\Observation;
use App\Models\ObservationPhoto;
use App\Models\Species;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    seedRoles();
});

/*
|--------------------------------------------------------------------------
| Isolasi data antar pengguna (otorisasi pada level data)
|--------------------------------------------------------------------------
*/

test('pengguna hanya melihat observasi miliknya sendiri di halaman riwayat', function () {
    $mine = citizenUser();
    $other = citizenUser();

    Observation::factory()->count(2)->create(['user_id' => $mine->id, 'status' => 'pending']);
    Observation::factory()->count(3)->create(['user_id' => $other->id, 'status' => 'pending']);

    // Halaman daftar /user/observasi sendiri sedang rusak (lihat
    // MissingPageComponentTest), jadi isolasi data diuji lewat halaman riwayat.
    $this->actingAs($mine)
        ->get('/user/observasi/riwayat')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('user/observasi/riwayat')
            ->has('observations', 2));
});

test('pengguna tidak dapat membuka detail observasi milik orang lain', function () {
    $observation = Observation::factory()->create(['user_id' => citizenUser()->id]);

    $this->actingAs(citizenUser())
        ->get("/user/observasi/{$observation->id}")
        ->assertForbidden();
});

test('pengguna tidak dapat menghapus observasi milik orang lain', function () {
    $observation = Observation::factory()->pending()->create(['user_id' => citizenUser()->id]);

    $this->actingAs(citizenUser())
        ->delete("/user/observasi/{$observation->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('observations', ['id' => $observation->id]);
});

test('observasi yang sudah diverifikasi pakar tidak dapat dihapus pengguna', function () {
    $user = citizenUser();
    $observation = Observation::factory()->verified()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->delete("/user/observasi/{$observation->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('observations', ['id' => $observation->id]);
});

test('observasi yang sudah diverifikasi pakar tidak dapat diedit pengguna', function () {
    $user = citizenUser();
    $observation = Observation::factory()->verified()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get("/user/observasi/{$observation->id}/edit")
        ->assertForbidden();
});

test('pengguna dapat menghapus observasinya sendiri beserta file fotonya', function () {
    Storage::fake('public');
    $user = citizenUser();
    $observation = Observation::factory()->pending()->create(['user_id' => $user->id]);

    Storage::disk('public')->put('observations/anoa.jpg', 'isi-foto');
    $photo = ObservationPhoto::factory()->create([
        'observation_id' => $observation->id,
        'file_path' => 'observations/anoa.jpg',
    ]);

    $this->actingAs($user)
        ->delete("/user/observasi/{$observation->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('observations', ['id' => $observation->id]);
    $this->assertDatabaseMissing('observation_photos', ['id' => $photo->id]);
    Storage::disk('public')->assertMissing('observations/anoa.jpg');
});

test('halaman riwayat hanya menampilkan observasi yang belum terverifikasi', function () {
    $user = citizenUser();

    Observation::factory()->pending()->create(['user_id' => $user->id]);
    Observation::factory()->draft()->create(['user_id' => $user->id]);
    Observation::factory()->rejected()->create(['user_id' => $user->id]);
    Observation::factory()->verified()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get('/user/observasi/riwayat')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('user/observasi/riwayat')
            ->has('observations', 3));
});

test('halaman kontribusi hanya menampilkan observasi terverifikasi', function () {
    $user = citizenUser();
    $species = Species::factory()->create();

    Observation::factory()->verified()->create(['user_id' => $user->id, 'species_id' => $species->id]);
    Observation::factory()->pending()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get('/user/kontribusi')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('user/kontribusi')
            ->has('observations', 1));
});
