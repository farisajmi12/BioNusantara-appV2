<?php

use App\Models\Observation;
use App\Models\Species;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('P5: user cannot inject species_id ai_confidence or species_name_ai on observation store', function () {
    Storage::fake('public');
    Http::fake([
        'http://127.0.0.1:5000/*' => Http::response([
            'success' => true,
            'prediction' => 'Spizaetus_bartelsi',
            'category' => 'burung',
        ], 200),
    ]);

    $user = User::factory()->create(['role_id' => 3]);
    $species = Species::factory()->create();
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $photo = UploadedFile::fake()->createWithContent('elang.png', $pngBytes);

    $response = $this->actingAs($user)->post(route('observations.store'), [
        'category' => 'auto',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'photo' => $photo,
        'status' => 'pending',
        // Injected internal fields
        'species_id' => $species->id,
        'ai_confidence' => 99.99,
        'species_name_ai' => 'Panthera_injected',
    ]);

    $response->assertRedirect('/user/observasi/riwayat');

    $observation = Observation::where('user_id', $user->id)->firstOrFail();

    expect($observation->species_id)->toBeNull()
        ->and($observation->ai_confidence)->toBeNull()
        ->and($observation->species_name_ai)->toBe('Spizaetus bartelsi');
});

test('P5: user cannot inject species_id ai_confidence or species_name_ai on observation update', function () {
    Storage::fake('public');
    Http::fake();

    $user = User::factory()->create(['role_id' => 3]);
    $species = Species::factory()->create();
    $observation = Observation::factory()->create([
        'user_id' => $user->id,
        'species_id' => null,
        'ai_confidence' => null,
        'species_name_ai' => 'Initial AI',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($user)->put(route('observations.update', $observation), [
        'category' => 'mamalia',
        'latitude' => -7.15,
        'longitude' => 110.42,
        'status' => 'pending',
        'species_id' => $species->id,
        'ai_confidence' => 99.99,
        'species_name_ai' => 'Panthera_injected',
    ]);

    $response->assertRedirect('/user/observasi/riwayat');

    $observation->refresh();
    expect($observation->species_id)->toBeNull()
        ->and($observation->ai_confidence)->toBeNull()
        ->and($observation->species_name_ai)->toBe('Initial AI');
});
