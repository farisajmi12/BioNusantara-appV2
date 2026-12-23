<?php

use App\Models\User;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

test('P3: google oauth callback does not link or login unverified local account with same email', function () {
    $unverifiedLocalUser = User::factory()->unverified()->create([
        'email' => 'korban@test.com',
        'role_id' => 3,
        'is_active' => true,
        'google_id' => null,
        'auth_provider' => 'email',
    ]);

    $googleUser = Mockery::mock(SocialiteUser::class);
    $googleUser->shouldReceive('getId')->andReturn('g-99999');
    $googleUser->shouldReceive('getName')->andReturn('Korban');
    $googleUser->shouldReceive('getEmail')->andReturn('korban@test.com');

    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($googleUser);

    $response = $this->get('/auth/google/callback');

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('oauth');

    $unverifiedLocalUser->refresh();
    expect($unverifiedLocalUser->google_id)->toBeNull()
        ->and($unverifiedLocalUser->auth_provider)->toBe('email');
});

test('P3: google oauth callback links and logs in verified active local account', function () {
    $verifiedLocalUser = User::factory()->create([
        'email' => 'terverifikasi@test.com',
        'role_id' => 3,
        'is_active' => true,
        'google_id' => null,
        'auth_provider' => 'email',
    ]);

    $googleUser = Mockery::mock(SocialiteUser::class);
    $googleUser->shouldReceive('getId')->andReturn('g-77777');
    $googleUser->shouldReceive('getName')->andReturn('Terverifikasi');
    $googleUser->shouldReceive('getEmail')->andReturn('terverifikasi@test.com');

    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($googleUser);

    $response = $this->get('/auth/google/callback');

    $this->assertAuthenticatedAs($verifiedLocalUser);
    $response->assertRedirect('/dashboard');

    $verifiedLocalUser->refresh();
    expect($verifiedLocalUser->google_id)->toBe('g-77777')
        ->and($verifiedLocalUser->auth_provider)->toBe('google');
});
