<?php

use App\Models\Observation;
use App\Models\Species;
use App\Models\User;
use App\Services\Expert\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    DB::table('roles')->insertOrIgnore([
        ['id' => 1, 'name' => 'admin',  'display_name' => 'Administrator', 'created_at' => now(), 'updated_at' => now()],
        ['id' => 2, 'name' => 'expert', 'display_name' => 'Pakar',         'created_at' => now(), 'updated_at' => now()],
        ['id' => 3, 'name' => 'user',   'display_name' => 'Pengguna',      'created_at' => now(), 'updated_at' => now()],
    ]);
});

test('TC-08: VerificationService throws ValidationException when verifying non-pending observation', function () {
    $expert = User::factory()->create(['role_id' => 2]);
    $species = Species::factory()->create();
    $verifiedObservation = Observation::factory()->verified()->create([
        'species_id' => $species->id,
    ]);

    $service = new VerificationService();

    expect(fn () => $service->processVerification([
        'observation_id' => $verifiedObservation->id,
        'is_valid' => true,
        'species_id' => $species->id,
        'notes' => 'Ulang verifikasi',
    ], $expert->id))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('verifications', 0);
});
