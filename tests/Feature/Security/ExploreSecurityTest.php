<?php

use App\Models\Observation;
use App\Models\Species;

test('P2: guest receives 404 for pending or rejected observation detail and 200 for verified observation', function () {
    $species = Species::factory()->create();

    $verifiedObs = Observation::factory()->verified()->create(['species_id' => $species->id]);
    $pendingObs = Observation::factory()->create(['species_id' => $species->id, 'status' => 'pending']);
    $rejectedObs = Observation::factory()->rejected()->create(['species_id' => $species->id]);

    $this->get(route('species.detail', ['id' => $verifiedObs->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('detailSpesies')
            ->where('observation.id', $verifiedObs->id)
        );

    $this->get(route('species.detail', ['id' => $pendingObs->id]))->assertNotFound();
    $this->get(route('species.detail', ['id' => $rejectedObs->id]))->assertNotFound();
});
