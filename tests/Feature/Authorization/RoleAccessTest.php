<?php

use App\Models\Observation;

beforeEach(function () {
    seedRoles();
});

test('tamu diarahkan ke halaman login saat membuka area admin', function () {
    $this->get('/admin/users')->assertRedirect('/login');
});

test('admin dapat membuka halaman kelola user', function () {
    $this->actingAs(adminUser())
        ->get('/admin/users')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/users/index'));
});

test('user biasa ditolak saat membuka area admin', function () {
    $this->actingAs(citizenUser())
        ->get('/admin/users')
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error');
});

test('pakar tidak dapat membuka area admin', function () {
    $this->actingAs(expertUser())
        ->get('/admin/verifikasi-ahli')
        ->assertRedirect('/dashboard');
});

test('user biasa tidak dapat membuka halaman verifikasi pakar', function () {
    $this->actingAs(citizenUser())
        ->get('/expert/verifikasi')
        ->assertRedirect('/dashboard');
});

test('pakar dapat membuka halaman verifikasi observasi', function () {
    $this->actingAs(expertUser())
        ->get('/expert/verifikasi')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('expert/verifikasi/index'));
});

test('user biasa tidak dapat menembus route pakar untuk memverifikasi observasi', function () {
    $observation = Observation::factory()->pending()->create();

    $this->actingAs(citizenUser())
        ->post('/expert/verifikasi', [
            'observation_id' => $observation->id,
            'is_valid' => true,
        ])
        ->assertRedirect('/dashboard');

    expect($observation->fresh()->status)->toBe('pending');
    $this->assertDatabaseCount('verifications', 0);
});

test('pengguna yang belum verifikasi email dialihkan ke halaman verifikasi', function () {
    $user = citizenUser(['email_verified_at' => null]);

    $this->actingAs($user)
        ->get('/user/observasi')
        ->assertRedirect(route('verification.notice'));
});
