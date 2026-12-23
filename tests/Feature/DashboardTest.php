<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('users without explicit role_id receive 403 from dashboard because role is unrecognized', function () {
    $user = User::factory()->create(); // in-memory role_id is null before refresh
    $this->actingAs($user);

    $this->get(route('dashboard'))->assertForbidden();
});

test('regular users with role_id 3 can visit the user dashboard', function () {
    $user = User::factory()->create(['role_id' => 3]);
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('user/dashboard'));
});

test('expert users with role_id 2 can visit the expert dashboard', function () {
    $expert = User::factory()->create(['role_id' => 2]);
    $this->actingAs($expert);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('expert/dashboard'));
});

test('admin can visit the dashboard', function () {
    $admin = User::factory()->create(['role_id' => 1]); // 1 = admin
    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/dashboard'));
});
