<?php

use App\Models\User;

test('TC-13: inactive user with is_active false should not be able to login or access protected routes', function () {
    $inactiveUser = User::factory()->create([
        'email' => 'nonaktif@test.com',
        'role_id' => 3,
        'is_active' => false,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'nonaktif@test.com',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors();
});

test('TC-14: role middleware blocks non-admin from admin and expert routes and admin cannot delete self', function () {
    $user = User::factory()->create(['role_id' => 3]);
    $admin = User::factory()->create(['role_id' => 1]);
    $targetUser = User::factory()->create(['role_id' => 3, 'is_active' => true]);

    // Non-admin blocked from admin & expert routes
    $this->actingAs($user)
        ->get(route('admin.users.index'))
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error');

    $this->actingAs($user)
        ->get(route('expert.verification.index'))
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error');

    // Admin toggles target user active status and updates role
    $this->actingAs($admin)
        ->patch(route('admin.users.toggle', $targetUser))
        ->assertStatus(302)
        ->assertSessionHas('success');

    expect((bool) $targetUser->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $targetUser), ['role_id' => 2])
        ->assertStatus(302)
        ->assertSessionHas('success');

    expect((int) $targetUser->fresh()->role_id)->toBe(2);

    // Admin cannot delete own account
    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertStatus(302)
        ->assertSessionHas('error');

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});
