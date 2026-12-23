<?php

use App\Models\User;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;

test('TC-12: google oauth callback creates verified user with default role 3 and logs them in', function () {
    $googleUser = Mockery::mock(SocialiteUser::class);
    $googleUser->shouldReceive('getId')->andReturn('g-12345');
    $googleUser->shouldReceive('getName')->andReturn('Andi');
    $googleUser->shouldReceive('getEmail')->andReturn('andi.google@test.com');

    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andReturn($googleUser);

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect('/dashboard');
    $this->assertAuthenticated();

    $this->assertDatabaseHas('users', [
        'email' => 'andi.google@test.com',
        'name' => 'Andi',
        'google_id' => 'g-12345',
        'auth_provider' => 'google',
        'role_id' => 3,
        'is_active' => 1,
    ]);

    $createdUser = User::where('email', 'andi.google@test.com')->firstOrFail();
    expect($createdUser->email_verified_at)->not->toBeNull();
});
