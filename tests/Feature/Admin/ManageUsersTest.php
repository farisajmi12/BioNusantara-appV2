<?php

use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    seedRoles();
});

test('admin dapat menonaktifkan lalu mengaktifkan kembali akun user', function () {
    $admin = adminUser();
    $user = citizenUser(['is_active' => true]);

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/toggle")->assertRedirect();
    expect($user->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/toggle")->assertRedirect();
    expect($user->fresh()->is_active)->toBeTrue();
});

test('admin dapat mereset password user', function () {
    $admin = adminUser();
    $user = citizenUser(['password' => 'PasswordLama123!']);

    $this->actingAs($admin)->put("/admin/users/{$user->id}/reset-password", [
        'password' => 'PasswordBaru123!',
    ])->assertRedirect();

    expect(Hash::check('PasswordBaru123!', $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('PasswordLama123!', $user->fresh()->password))->toBeFalse();
});

test('reset password dengan password terlalu pendek ditolak', function () {
    $admin = adminUser();
    $user = citizenUser(['password' => 'PasswordLama123!']);

    $this->actingAs($admin)->put("/admin/users/{$user->id}/reset-password", [
        'password' => 'pendek',
    ])->assertSessionHasErrors('password');

    expect(Hash::check('PasswordLama123!', $user->fresh()->password))->toBeTrue();
});

test('admin dapat mengubah otoritas user menjadi pakar', function () {
    $admin = adminUser();
    $user = citizenUser();

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/role", [
        'role_id' => 2,
    ])->assertRedirect();

    expect($user->fresh()->role_id)->toBe(2);
});

test('perubahan otoritas dengan role_id yang tidak ada ditolak validasi', function () {
    $admin = adminUser();
    $user = citizenUser();

    $this->actingAs($admin)->patch("/admin/users/{$user->id}/role", [
        'role_id' => 99,
    ])->assertSessionHasErrors('role_id');

    expect($user->fresh()->role_id)->toBe(3);
});

test('admin tidak dapat menghapus akunnya sendiri', function () {
    $admin = adminUser();

    $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertRedirect();

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('admin dapat menghapus akun user lain', function () {
    $admin = adminUser();
    $user = citizenUser();

    $this->actingAs($admin)->delete("/admin/users/{$user->id}")->assertRedirect();

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('pakar tidak dapat mengubah status akun user', function () {
    $user = citizenUser(['is_active' => true]);

    $this->actingAs(expertUser())
        ->patch("/admin/users/{$user->id}/toggle")
        ->assertRedirect('/dashboard');

    expect($user->fresh()->is_active)->toBeTrue();
});

test('user biasa tidak dapat menghapus akun lain', function () {
    $target = citizenUser();

    $this->actingAs(citizenUser())
        ->delete("/admin/users/{$target->id}")
        ->assertRedirect('/dashboard');

    $this->assertDatabaseHas('users', ['id' => $target->id]);
});

test('admin tidak melihat akunnya sendiri di daftar kelola user', function () {
    $admin = adminUser();
    citizenUser();
    citizenUser();

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/users/index')
            ->has('users.data', 2));
});
