<?php

use App\Mail\ExpertApplicationSubmitted;
use App\Models\ExpertApplication;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    seedRoles();
    Storage::fake(config('filesystems.default'));
    Mail::fake();
});

test('tamu dapat mengajukan diri sebagai pakar: akun, pengajuan, dan email terkirim', function () {
    Event::fake([Registered::class]);

    $response = $this->post('/ajukan-pakar', expertApplicationPayload([
        'credential' => UploadedFile::fake()->create('surat-keterangan.pdf', 500, 'application/pdf'),
    ]));

    $response->assertRedirect(route('verification.notice'));
    $this->assertAuthenticated();

    $user = User::where('email', 'rina.wijaya@univ-nusantara.ac.id')->first();

    expect($user)->not->toBeNull()
        ->and($user->role_id)->toBe(3)
        ->and($user->is_active)->toBeTruthy();

    $application = ExpertApplication::first();

    expect($application->status)->toBe('pending')
        ->and($application->institution)->toBe('Universitas Nusantara')
        ->and($application->user_id)->toBe($user->id);

    Storage::disk(config('filesystems.default'))->assertExists($application->credential_path);

    Mail::assertSent(ExpertApplicationSubmitted::class, fn ($mail) => $mail->hasTo('rina.wijaya@univ-nusantara.ac.id'));
    Event::assertDispatched(Registered::class);
});

test('kredensial disimpan di disk privat, bukan di folder publik', function () {
    $this->post('/ajukan-pakar', expertApplicationPayload([
        'credential' => UploadedFile::fake()->create('kredensial.pdf', 200, 'application/pdf'),
    ]));

    $path = ExpertApplication::first()->credential_path;

    expect($path)->toStartWith('credentials/');
    Storage::disk('public')->assertMissing($path);
});

test('bio yang terlalu pendek ditolak', function () {
    $this->post('/ajukan-pakar', expertApplicationPayload([
        'bio' => 'Peneliti.',
        'credential' => UploadedFile::fake()->create('kredensial.pdf', 200, 'application/pdf'),
    ]))->assertSessionHasErrors('bio');

    $this->assertDatabaseCount('expert_applications', 0);
    Mail::assertNothingSent();
});

test('kredensial harus berupa pdf atau gambar', function () {
    $this->post('/ajukan-pakar', expertApplicationPayload([
        'credential' => UploadedFile::fake()->create('catatan.txt', 10, 'text/plain'),
    ]))->assertSessionHasErrors('credential');

    $this->assertDatabaseCount('expert_applications', 0);
});

test('email yang sudah terdaftar tidak dapat dipakai mengajukan pakar sebagai tamu', function () {
    $existing = citizenUser(['email' => 'sudah-ada@example.com']);

    $this->post('/ajukan-pakar', expertApplicationPayload([
        'email' => $existing->email,
        'credential' => UploadedFile::fake()->create('kredensial.pdf', 200, 'application/pdf'),
    ]))->assertSessionHasErrors('email');

    $this->assertDatabaseCount('expert_applications', 0);
});

test('password yang terlalu pendek saat mendaftar pakar ditolak', function () {
    $this->post('/ajukan-pakar', expertApplicationPayload([
        'password' => 'rahasia',
        'password_confirmation' => 'rahasia',
        'credential' => UploadedFile::fake()->create('kredensial.pdf', 200, 'application/pdf'),
    ]))->assertSessionHasErrors('password');

    $this->assertDatabaseCount('expert_applications', 0);
});

test('konfirmasi password yang tidak sama ditolak', function () {
    $this->post('/ajukan-pakar', expertApplicationPayload([
        'password' => 'RahasiaKuat123!',
        'password_confirmation' => 'RahasiaKuat124!',
        'credential' => UploadedFile::fake()->create('kredensial.pdf', 200, 'application/pdf'),
    ]))->assertSessionHasErrors('password');
});

test('pengguna yang masih punya pengajuan pending tidak dapat mengajukan lagi', function () {
    $user = citizenUser();
    ExpertApplication::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

    $this->actingAs($user)->post('/ajukan-pakar', expertApplicationPayload([
        'credential' => UploadedFile::fake()->create('kredensial.pdf', 200, 'application/pdf'),
    ]))->assertSessionHasErrors('general');

    $this->assertDatabaseCount('expert_applications', 1);
    Mail::assertNothingSent();
});

test('admin dan pakar diarahkan ke dashboard saat membuka form pengajuan pakar', function () {
    $this->actingAs(adminUser())->get('/ajukan-pakar')->assertRedirect(route('dashboard'));
    $this->actingAs(expertUser())->get('/ajukan-pakar')->assertRedirect(route('dashboard'));
});

test('form pengajuan pakar dapat dibuka tamu', function () {
    $this->get('/ajukan-pakar')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('expert-application/create')
            ->where('isGuest', true));
});

test('route pengajuan pakar dibatasi 5 permintaan per menit', function () {
    // Credential sengaja tidak dikirim supaya setiap request gagal di validasi
    // (302) dan tidak membuat pengajuan baru; yang diuji di sini hanya throttling.
    $payload = expertApplicationPayload();

    for ($i = 1; $i <= 5; $i++) {
        $this->post('/ajukan-pakar', $payload)->assertStatus(302);
    }

    $this->post('/ajukan-pakar', $payload)->assertStatus(429);
});
