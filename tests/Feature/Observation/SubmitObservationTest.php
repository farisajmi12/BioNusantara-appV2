<?php

use App\Models\Observation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    seedRoles();
    Storage::fake('public');
});

/*
|--------------------------------------------------------------------------
| Validasi input
|--------------------------------------------------------------------------
*/

test('pengiriman tanpa foto dan tanpa koordinat ditolak validasi', function () {
    $response = $this->actingAs(citizenUser())
        ->post('/user/observasi', ['category' => 'mamalia', 'status' => 'pending']);

    $response->assertSessionHasErrors(['latitude', 'longitude', 'photo']);
    $this->assertDatabaseCount('observations', 0);
});

test('berkas selain gambar tidak diterima sebagai foto observasi', function () {
    $response = $this->actingAs(citizenUser())->post('/user/observasi', observationPayload([
        'photo' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf'),
    ]));

    $response->assertSessionHasErrors('photo');
    $this->assertDatabaseCount('observations', 0);
});

test('kategori di luar daftar resmi ditolak', function () {
    $response = $this->actingAs(citizenUser())->post('/user/observasi', observationPayload([
        'category' => 'hoya',
        'photo' => fakeImageUpload('anoa.jpg'),
    ]));

    $response->assertSessionHasErrors('category');
    $this->assertDatabaseCount('observations', 0);
});

test('status selain draft atau pending ditolak', function () {
    $response = $this->actingAs(citizenUser())->post('/user/observasi', observationPayload([
        'status' => 'verified',
        'photo' => fakeImageUpload('anoa.jpg'),
    ]));

    $response->assertSessionHasErrors('status');
});

/*
|--------------------------------------------------------------------------
| Persistensi database + fake external API (AI engine)
|--------------------------------------------------------------------------
*/

test('draft tersimpan ke database beserta fotonya tanpa memanggil AI', function () {
    Http::fake();
    $user = citizenUser();

    $response = $this->actingAs($user)->post('/user/observasi', observationPayload([
        'status' => 'draft',
        'photo' => fakeImageUpload('anoa.jpg'),
    ]));

    $response->assertRedirect('/user/observasi/riwayat')->assertSessionHas('success');

    $observation = Observation::with('photos')->first();

    expect($observation)->not->toBeNull()
        ->and($observation->status)->toBe('draft')
        ->and($observation->user_id)->toBe($user->id)
        ->and($observation->species_name_ai)->toBeNull()
        ->and($observation->photos)->toHaveCount(1);

    Storage::disk('public')->assertExists($observation->photos->first()->file_path);
    Http::assertNothingSent();
});

test('observasi pending tersimpan lengkap dengan hasil prediksi AI', function () {
    Http::fake([
        '127.0.0.1:5000/*' => Http::response([
            'prediction' => 'Bubalus_depressicornis',
            'category' => 'mamalia',
        ], 200),
    ]);
    $user = citizenUser();

    $response = $this->actingAs($user)->post('/user/observasi', observationPayload([
        'photo' => fakeImageUpload('anoa.jpg'),
    ]));

    $response->assertRedirect('/user/observasi/riwayat');

    $observation = Observation::with('photos')->first();

    expect($observation->user_id)->toBe($user->id)
        ->and($observation->status)->toBe('pending')
        ->and($observation->species_name_ai)->toBe('Bubalus depressicornis')
        ->and($observation->category)->toBe('mamalia')
        ->and((float) $observation->latitude)->toEqual(-6.2088)
        ->and($observation->photos)->toHaveCount(1);

    Storage::disk('public')->assertExists($observation->photos->first()->file_path);

    Http::assertSent(fn ($request) => str_contains($request->url(), '/predict')
        && str_contains($request->body(), 'anoa.jpg')
        && str_contains($request->body(), 'mamalia'));
});

test('kategori auto ditimpa oleh kategori hasil deteksi AI', function () {
    Http::fake([
        '127.0.0.1:5000/*' => Http::response([
            'prediction' => 'Rhyticeros_undulatus',
            'category' => 'burung',
        ], 200),
    ]);

    $this->actingAs(citizenUser())->post('/user/observasi', observationPayload([
        'category' => 'auto',
        'photo' => fakeImageUpload('rangkong.jpg'),
    ]))->assertRedirect('/user/observasi/riwayat');

    $observation = Observation::first();

    expect($observation->category)->toBe('burung')
        ->and($observation->species_name_ai)->toBe('Rhyticeros undulatus');
});

test('observasi tetap tersimpan walau server AI sedang mati', function () {
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    $this->actingAs(citizenUser())->post('/user/observasi', observationPayload([
        'photo' => fakeImageUpload('anoa.jpg'),
    ]))->assertRedirect('/user/observasi/riwayat');

    $observation = Observation::first();

    expect($observation)->not->toBeNull()
        ->and($observation->status)->toBe('pending')
        ->and($observation->species_name_ai)->toBe('Gagal mendeteksi (Server AI Mati)');
});

test('respon error dari server AI tidak menggagalkan penyimpanan observasi', function () {
    Http::fake(['127.0.0.1:5000/*' => Http::response('Internal Server Error', 500)]);

    $this->actingAs(citizenUser())->post('/user/observasi', observationPayload([
        'photo' => fakeImageUpload('anoa.jpg'),
    ]))->assertRedirect('/user/observasi/riwayat');

    expect(Observation::count())->toBe(1)
        ->and(Observation::first()->species_name_ai)->toBeNull();
});
