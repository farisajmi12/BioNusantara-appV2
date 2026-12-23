<?php

use App\Models\Observation;
use App\Models\ObservationPhoto;
use App\Models\User;
use App\Services\User\ObservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    DB::table('roles')->insertOrIgnore([
        ['id' => 1, 'name' => 'admin',  'display_name' => 'Administrator', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 2, 'name' => 'expert', 'display_name' => 'Pakar',         'created_at' => now(), 'updated_at' => now()],
        ['id' => 3, 'name' => 'user',   'display_name' => 'Pengguna',      'created_at' => now(), 'updated_at' => now()],
    ]);
});

test('TC-05: ObservationService stores observation with primary photo and deletes both record and physical file', function () {
    Storage::fake('public');

    $user = User::factory()->create(['role_id' => 3]);
    $service = new ObservationService();

    // Valid 1x1 PNG bytes so test does not depend on PHP GD extension
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $photoFile = UploadedFile::fake()->createWithContent('komodo.png', $pngBytes);

    $observation = $service->store([
        'category' => 'reptil',
        'latitude' => -8.55,
        'longitude' => 119.49,
        'notes' => 'Catatan lapangan',
        'status' => 'pending',
        'photo' => $photoFile,
    ], $user->id);

    expect($observation)->toBeInstanceOf(Observation::class)
        ->and($observation->user_id)->toBe($user->id)
        ->and($observation->category)->toBe('reptil')
        ->and($observation->status)->toBe('pending');

    $photoRecord = ObservationPhoto::where('observation_id', $observation->id)->firstOrFail();
    expect((bool) $photoRecord->is_primary)->toBeTrue();
    Storage::disk('public')->assertExists($photoRecord->file_path);

    $deleted = $service->delete($observation);

    expect($deleted)->toBeTrue();
    Storage::disk('public')->assertMissing($photoRecord->file_path);
    $this->assertDatabaseMissing('observations', ['id' => $observation->id]);
    $this->assertDatabaseMissing('observation_photos', ['id' => $photoRecord->id]);
});
