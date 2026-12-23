<?php

use App\Models\Observation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

test('P6: POST observations.store enforces throttle 10 requests per minute and returns 429 on 11th request', function () {
    Storage::fake('public');
    Http::fake();

    $user = User::factory()->create(['role_id' => 3]);
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

    for ($i = 0; $i < 10; $i++) {
        $photo = UploadedFile::fake()->createWithContent("photo{$i}.png", $pngBytes);
        $this->actingAs($user)->post(route('observations.store'), [
            'category' => 'mamalia',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'photo' => $photo,
            'status' => 'pending',
        ])->assertStatus(302);
    }

    $photo11 = UploadedFile::fake()->createWithContent('photo11.png', $pngBytes);
    $this->actingAs($user)->post(route('observations.store'), [
        'category' => 'mamalia',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'photo' => $photo11,
        'status' => 'pending',
    ])->assertStatus(429);
});

test('P6: PUT observations.update enforces throttle 10 requests per minute and returns 429 on 11th request', function () {
    Storage::fake('public');
    Http::fake();

    $user = User::factory()->create(['role_id' => 3]);
    $observation = Observation::factory()->create([
        'user_id' => $user->id,
        'status' => 'pending',
    ]);

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)->put(route('observations.update', $observation), [
            'category' => 'mamalia',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'status' => 'pending',
        ])->assertStatus(302);
    }

    $this->actingAs($user)->put(route('observations.update', $observation), [
        'category' => 'mamalia',
        'latitude' => -6.2,
        'longitude' => 106.8,
        'status' => 'pending',
    ])->assertStatus(429);
});

test('P6: unauthorized access redirects guests to login and blocks regular users from admin and expert routes', function () {
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    $this->get(route('expert.verification.index'))->assertRedirect(route('login'));
    $this->get(route('observations.history'))->assertRedirect(route('login'));

    $regularUser = User::factory()->create(['role_id' => 3]);

    $this->actingAs($regularUser)
        ->get(route('admin.users.index'))
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error');

    $this->actingAs($regularUser)
        ->get(route('expert.verification.index'))
        ->assertRedirect('/dashboard')
        ->assertSessionHas('error');
});
