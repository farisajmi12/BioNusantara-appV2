<?php

use App\Models\Observation;
use App\Models\Species;
use App\Services\Expert\VerificationService;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    seedRoles();
});

test('pakar dapat menyetujui observasi pending dan statusnya menjadi verified', function () {
    $expert = expertUser();
    $species = Species::factory()->create();
    $observation = Observation::factory()->pending()->create();

    $response = $this->actingAs($expert)->post('/expert/verifikasi', [
        'observation_id' => $observation->id,
        'is_valid' => true,
        'species_id' => $species->id,
        'notes' => 'Cocok dengan ciri morfologi Anoa dataran rendah.',
    ]);

    // Inertia::location(): redirect biasa untuk request HTTP normal,
    // 409 + header X-Inertia-Location untuk request Inertia.
    $response->assertRedirect(route('expert.history.index'));

    $observation->refresh();

    expect($observation->status)->toBe('verified')
        ->and($observation->species_id)->toBe($species->id);

    $this->assertDatabaseHas('verifications', [
        'observation_id' => $observation->id,
        'expert_id' => $expert->id,
        'is_valid' => true,
        'notes' => 'Cocok dengan ciri morfologi Anoa dataran rendah.',
    ]);
});

test('permintaan Inertia menerima header X-Inertia-Location saat verifikasi disetujui', function () {
    $observation = Observation::factory()->pending()->create();

    $response = $this->actingAs(expertUser())
        ->withHeader('X-Inertia', 'true')
        ->post('/expert/verifikasi', [
            'observation_id' => $observation->id,
            'is_valid' => true,
        ]);

    $response->assertStatus(409);
    $response->assertHeader('X-Inertia-Location', route('expert.history.index'));

    expect($observation->fresh()->status)->toBe('verified');
});

test('pakar dapat menolak observasi dan datanya tidak dihapus', function () {
    $expert = expertUser();
    $observation = Observation::factory()->pending()->create();

    $this->actingAs($expert)->post('/expert/verifikasi', [
        'observation_id' => $observation->id,
        'is_valid' => false,
        'notes' => 'Foto terlalu buram untuk diverifikasi.',
    ])->assertRedirect();

    expect($observation->fresh()->status)->toBe('rejected');

    $this->assertDatabaseHas('observations', ['id' => $observation->id]);
    $this->assertDatabaseHas('verifications', [
        'observation_id' => $observation->id,
        'is_valid' => false,
    ]);
});

test('observasi yang sudah diverifikasi tidak dapat diverifikasi dua kali', function () {
    $expert = expertUser();
    $observation = Observation::factory()->pending()->create();
    $service = app(VerificationService::class);

    $service->processVerification([
        'observation_id' => $observation->id,
        'is_valid' => true,
        'species_id' => null,
        'notes' => null,
    ], $expert->id);

    expect(fn () => $service->processVerification([
        'observation_id' => $observation->id,
        'is_valid' => false,
        'species_id' => null,
        'notes' => null,
    ], $expert->id))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('verifications', 1);
    expect($observation->fresh()->status)->toBe('verified');
});

test('verifikasi dengan observation_id yang tidak ada ditolak validasi', function () {
    $this->actingAs(expertUser())->post('/expert/verifikasi', [
        'observation_id' => 999999,
        'is_valid' => true,
    ])->assertSessionHasErrors('observation_id');

    $this->assertDatabaseCount('verifications', 0);
});

test('pakar dapat melihat ringkasan statistik verifikasinya sendiri', function () {
    $expert = expertUser();
    $service = app(VerificationService::class);

    $valid = Observation::factory()->pending()->create();
    $invalid = Observation::factory()->pending()->create();

    $service->processVerification(['observation_id' => $valid->id, 'is_valid' => true], $expert->id);
    $service->processVerification(['observation_id' => $invalid->id, 'is_valid' => false], $expert->id);

    // Verifikasi milik pakar lain tidak boleh ikut terhitung.
    $otherObservation = Observation::factory()->pending()->create();
    $service->processVerification(['observation_id' => $otherObservation->id, 'is_valid' => true], expertUser()->id);

    $statistics = $service->getExpertStatistics($expert->id);

    expect($statistics['total'])->toBe(2)
        ->and($statistics['verified'])->toBe(1)
        ->and($statistics['rejected'])->toBe(1);
});

test('hanya observasi berstatus pending yang muncul di daftar tunggu pakar', function () {
    $expert = expertUser();

    Observation::factory()->pending()->count(2)->create();
    Observation::factory()->verified()->create();
    Observation::factory()->rejected()->create();

    $this->actingAs($expert)
        ->get('/expert/verifikasi')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('expert/verifikasi/index')
            ->has('pendingObservations', 2));
});
