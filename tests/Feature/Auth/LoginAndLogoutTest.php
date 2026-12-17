<?php

use App\Models\User;

beforeEach(function () {
    seedRoles();
});

test('user terdaftar dapat masuk dan diarahkan ke dashboard', function () {
    $user = citizenUser(['password' => 'RahasiaKuat123!']);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'RahasiaKuat123!',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('login dengan password salah ditolak dan tidak membuat sesi', function () {
    $user = citizenUser(['password' => 'RahasiaKuat123!']);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'PasswordSalah123!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('email yang tidak terdaftar tidak dapat masuk', function () {
    $response = $this->post(route('login.store'), [
        'email' => 'tidak-terdaftar@example.com',
        'password' => 'RahasiaKuat123!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('halaman login bisa dibuka tamu', function () {
    $this->get(route('login'))->assertOk();
});

test('user yang sudah masuk dapat keluar dan sesinya dibersihkan', function () {
    $user = citizenUser();

    $response = $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('akun yang dinonaktifkan admin masih bisa masuk (celah keamanan yang belum ditangani)', function () {
    // TEMUAN: kolom users.is_active tidak pernah diperiksa di jalur login
    // maupun di middleware. Test ini mengunci perilaku saat ini supaya
    // perbaikannya bisa diverifikasi setelah diimplementasikan.
    $user = User::factory()->citizen()->inactive()->create(['password' => 'RahasiaKuat123!']);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'RahasiaKuat123!',
    ]);

    $this->assertAuthenticatedAs($user);
});
