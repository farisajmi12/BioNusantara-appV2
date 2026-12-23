<?php

use App\Models\Observation;
use App\Models\Species;
use App\Models\User;
use App\Services\Expert\VerificationService;
use App\Services\User\ObservationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;

test('P4: Expert VerificationController does not dump raw exception and returns generic error', function () {
    Log::spy();

    $expert = User::factory()->create(['role_id' => 2]);
    $species = Species::factory()->create();
    $observation = Observation::factory()->create(['status' => 'pending']);

    $mockService = Mockery::mock(VerificationService::class);
    $mockService->shouldReceive('processVerification')
        ->once()
        ->andThrow(new \RuntimeException('SECRET_DB_STACK_TRACE_LEAK'));
    $this->app->instance(VerificationService::class, $mockService);

    $response = $this->actingAs($expert)->post(route('expert.verification.store'), [
        'observation_id' => $observation->id,
        'is_valid' => true,
        'species_id' => $species->id,
    ]);

    $response->assertStatus(302);
    $response->assertSessionHas('error');
    expect(session('error'))->not->toContain('SECRET_DB_STACK_TRACE_LEAK')
        ->and($response->getContent())->not->toContain('SECRET_DB_STACK_TRACE_LEAK');

    Log::shouldHaveReceived('error')->once();
});

test('P4: ObservationController does not expose raw exception message in flash error', function () {
    Storage::fake('public');
    Http::fake();
    Log::spy();

    $user = User::factory()->create(['role_id' => 3]);
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $photo = UploadedFile::fake()->createWithContent('elang.png', $pngBytes);

    $mockService = Mockery::mock(ObservationService::class);
    $mockService->shouldReceive('store')
        ->once()
        ->andThrow(new \RuntimeException('INTERNAL_DISK_PATH_LEAK'));
    $this->app->instance(ObservationService::class, $mockService);

    $response = $this->actingAs($user)->post(route('observations.store'), [
        'category' => 'mamalia',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'photo' => $photo,
        'status' => 'pending',
    ]);

    $response->assertStatus(302);
    $response->assertSessionHas('error');
    expect(session('error'))->not->toContain('INTERNAL_DISK_PATH_LEAK');

    Log::shouldHaveReceived('error')->once();
});

test('P4: SocialAuthController does not expose raw exception message in oauth error', function () {
    Log::spy();

    Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
    Socialite::shouldReceive('user')->andThrow(new \RuntimeException('OAUTH_INTERNAL_TOKEN_LEAK'));

    $response = $this->get('/auth/google/callback');

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('oauth');

    $oauthErrors = session('errors')->get('oauth');
    expect($oauthErrors[0])->not->toContain('OAUTH_INTERNAL_TOKEN_LEAK');

    Log::shouldHaveReceived('error')->once();
});
