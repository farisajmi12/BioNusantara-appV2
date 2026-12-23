<?php

use App\Models\Observation;
use App\Models\Species;

test('TC-16a: public explore page renders only verified observations', function () {
    $species = Species::factory()->create(['common_name' => 'Komodo', 'scientific_name' => 'Varanus komodoensis']);

    $verifiedObs = Observation::factory()->verified()->create([
        'species_id' => $species->id,
    ]);

    $pendingObs = Observation::factory()->create([
        'species_id' => $species->id,
        'status' => 'pending',
    ]);

    $response = $this->get(route('explore'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Jelajah')
        ->has('observations', 1)
        ->where('observations.0.id', $verifiedObs->id)
    );
});

test('TC-16b: guest can view public detail page for verified observation', function () {
    $species = Species::factory()->create(['common_name' => 'Anoa', 'scientific_name' => 'Bubalus depressicornis']);
    $verifiedObs = Observation::factory()->verified()->create([
        'species_id' => $species->id,
    ]);

    $response = $this->get(route('species.detail', ['id' => $verifiedObs->id]));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('detailSpesies')
        ->where('observation.id', $verifiedObs->id)
    );
});

test('TC-16c: guest should not be able to view public detail page for unverified pending observation', function () {
    $species = Species::factory()->create();
    $pendingObs = Observation::factory()->create([
        'species_id' => $species->id,
        'status' => 'pending',
    ]);

    $this->get(route('species.detail', ['id' => $pendingObs->id]))
        ->assertNotFound();
});
