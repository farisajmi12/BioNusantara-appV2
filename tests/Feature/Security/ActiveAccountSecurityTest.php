<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

test('P1: inactive user is rejected on email/password login with generic credential error', function () {
    $inactiveUser = User::factory()->create([
        'email' => 'nonaktif@test.com',
        'password' => Hash::make('password123'),
        'role_id' => 3,
        'is_active' => false,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $inactiveUser->email,
        'password' => 'password123',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');

    // Pesan error harus generik (sama dengan salah password/email tidak terdaftar)
    $errors = session('errors')->get('email');
    expect($errors[0])->toBe(__('auth.failed'));
});

test('P1: inactive user is rejected on Google OAuth callback', function () {
    $inactiveUser = User::factory()->create([
        'email' => 'google-nonaktif@test.com',
        'role_id' => 3,
        'is_active' => false,
        'google_id' => 'g-inactive-1',
        'auth_provider' => 'google',
    ]);

    $googleUser = Mockery::mock(SocialiteUser::class);
    $googleUser->shouldReceive('getId')->andReturn('g-inactive-1');
    $googleUser->shouldReceive('getName')->andReturn('Nonaktif');
    $googleUser->shouldReceive('getEmail')->andReturn($inactiveUser->email);

    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($googleUser);

    $response = $this->get('/auth/google/callback');

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('oauth');
});

test('P1: already logged-in inactive user is logged out and redirected to login on private role route', function () {
    $inactiveUser = User::factory()->create([
        'role_id' => 3,
        'is_active' => false,
    ]);

    $response = $this->actingAs($inactiveUser)->get(route('observations.history'));

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHas('error');
});
