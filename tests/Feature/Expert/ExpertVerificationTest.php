<?php

use App\Models\Observation;
use App\Models\Species;
use App\Models\User;

test('TC-06: expert can approve pending observation and record verification', function () {
    $expert = User::factory()->create(['role_id' => 2]);
    $species = Species::factory()->create([
        'scientific_name' => 'Varanus komodoensis',
        'category' => 'reptil',
    ]);
    $observation = Observation::factory()->create([
        'status' => 'pending',
        'species_id' => null,
    ]);

    $response = $this->actingAs($expert)->post(route('expert.verification.store'), [
        'observation_id' => $observation->id,
        'is_valid' => true,
        'species_id' => $species->id,
        'notes' => 'Ciri morfologi sesuai.',
    ]);

    $response->assertRedirect(route('expert.history.index'));

    $this->assertDatabaseHas('observations', [
        'id' => $observation->id,
        'status' => 'verified',
        'species_id' => $species->id,
    ]);

    $this->assertDatabaseHas('verifications', [
        'observation_id' => $observation->id,
        'expert_id' => $expert->id,
        'is_valid' => 1,
        'notes' => 'Ciri morfologi sesuai.',
    ]);
});

test('TC-07: expert verification validation rejects missing or non-existent observation and species and oversized notes', function () {
    $expert = User::factory()->create(['role_id' => 2]);

    $response = $this->actingAs($expert)->post(route('expert.verification.store'), [
        'observation_id' => 99999,
        'is_valid' => true,
        'species_id' => 88888,
        'notes' => str_repeat('a', 1001),
    ]);

    $response->assertStatus(302);
    $response->assertSessionHasErrors(['observation_id', 'species_id', 'notes']);
    $this->assertDatabaseCount('verifications', 0);
});
