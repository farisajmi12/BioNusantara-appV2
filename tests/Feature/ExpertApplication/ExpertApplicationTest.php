<?php

use App\Mail\ExpertApplicationApproved;
use App\Mail\ExpertApplicationSubmitted;
use App\Models\ExpertApplication;
use App\Models\User;
use Database\Factories\ExpertApplicationFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

test('TC-09: rejects guest expert application with invalid bio duplicate email or unsupported credential file', function () {
    Storage::fake();
    Mail::fake();

    User::factory()->create([
        'email' => 'pakar@test.com',
        'role_id' => 3,
    ]);

    $response = $this->post(route('expert-application.store'), [
        'full_name' => 'Dr. Budi',
        'institution' => 'LIPI',
        'bio' => 'Singkat',
        'email' => 'pakar@test.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'credential' => UploadedFile::fake()->create('virus.exe', 100),
    ]);

    $response->assertStatus(302);
    $response->assertSessionHasErrors(['bio', 'email', 'credential']);

    $this->assertDatabaseCount('expert_applications', 0);
    Mail::assertNothingSent();
});

test('TC-10: guest submits expert application and admin approves promoting user role to expert with mails sent', function () {
    Storage::fake();
    Mail::fake();

    $admin = User::factory()->create(['role_id' => 1]);

    // Step 1: Guest submits expert application
    $response = $this->post(route('expert-application.store'), [
        'full_name' => 'Dr. Rina',
        'institution' => 'BRIN',
        'bio' => 'Peneliti taksonomi burung endemik Kalimantan selama 10 tahun.',
        'email' => 'rina@test.com',
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
        'credential' => UploadedFile::fake()->create('ijazah.pdf', 500, 'application/pdf'),
    ]);

    $response->assertRedirect(route('verification.notice'));

    $applicant = User::where('email', 'rina@test.com')->firstOrFail();
    expect((int) $applicant->role_id)->toBe(3);

    $application = ExpertApplication::where('user_id', $applicant->id)->firstOrFail();
    expect($application->status)->toBe('pending');
    Storage::assertExists($application->credential_path);

    Mail::assertSent(ExpertApplicationSubmitted::class, fn ($mail) => $mail->hasTo('rina@test.com'));

    // Step 2: Admin approves the application
    $approveResponse = $this->actingAs($admin)->patch(route('admin.verification.verify', $application), [
        'status' => 'approved',
    ]);

    $approveResponse->assertStatus(302);
    $approveResponse->assertSessionHas('success');

    $application->refresh();
    $applicant->refresh();

    expect($application->status)->toBe('approved')
        ->and($application->reviewed_at)->not->toBeNull()
        ->and((int) $applicant->role_id)->toBe(2)
        ->and($applicant->expert_verified_at)->not->toBeNull();

    Mail::assertSent(ExpertApplicationApproved::class, fn ($mail) => $mail->hasTo('rina@test.com'));
});

test('TC-11: non-admin users cannot access admin expert verification endpoints or download credentials', function () {
    Storage::fake();

    $user = User::factory()->create(['role_id' => 3]);
    $expert = User::factory()->create(['role_id' => 2]);
    $application = ExpertApplicationFactory::new()->create([
        'user_id' => $user->id,
        'status' => 'pending',
    ]);

    foreach ([$user, $expert] as $nonAdmin) {
        $this->actingAs($nonAdmin)
            ->get(route('admin.verification.index'))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->actingAs($nonAdmin)
            ->get(route('admin.verification.credential', $application))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');

        $this->actingAs($nonAdmin)
            ->patch(route('admin.verification.verify', $application), [
                'status' => 'approved',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error');
    }

    $this->assertDatabaseHas('expert_applications', [
        'id' => $application->id,
        'status' => 'pending',
    ]);
});
