<?php

use App\Models\Observation;
use App\Models\User;

test('TC-04: another user cannot view edit update or delete someone elses observation and owner cannot delete verified observation', function () {
    $owner = User::factory()->create(['role_id' => 3]);
    $otherUser = User::factory()->create(['role_id' => 3]);

    $pendingObs = Observation::factory()->create([
        'user_id' => $owner->id,
        'status' => 'pending',
    ]);

    $verifiedObs = Observation::factory()->verified()->create([
        'user_id' => $owner->id,
    ]);

    // Other user forbidden on edit, update, delete
    $this->actingAs($otherUser)
        ->get(route('observations.edit', $pendingObs))
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->put(route('observations.update', $pendingObs), [
            'status' => 'pending',
            'notes' => 'Diubah pihak lain',
        ])
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->delete(route('observations.destroy', $pendingObs))
        ->assertForbidden();

    // Owner cannot edit/update/delete verified observation
    $this->actingAs($owner)
        ->get(route('observations.edit', $verifiedObs))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('observations.destroy', $verifiedObs))
        ->assertForbidden();

    $this->assertDatabaseHas('observations', ['id' => $pendingObs->id]);
    $this->assertDatabaseHas('observations', ['id' => $verifiedObs->id]);
});
