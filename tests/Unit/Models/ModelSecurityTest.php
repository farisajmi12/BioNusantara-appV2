<?php

use App\Models\ExpertApplication;
use App\Models\User;
use App\Models\Verification;
use Illuminate\Support\Facades\Hash;

/*
|--------------------------------------------------------------------------
| Unit test keamanan & integritas data pada level model (tanpa database)
|--------------------------------------------------------------------------
*/

test('password user otomatis di-hash, tidak pernah tersimpan apa adanya', function () {
    $user = new User(['password' => 'rahasia123']);

    expect($user->password)->not->toBe('rahasia123')
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();
});

test('password dan data sensitif lain disembunyikan saat user diserialisasi', function () {
    $user = new User([
        'name' => 'Jinwoo',
        'email' => 'jinwoo@example.com',
        'password' => 'rahasia123',
        'two_factor_secret' => 'abc',
    ]);

    $array = $user->toArray();

    expect($array)->not->toHaveKey('password')
        ->not->toHaveKey('two_factor_secret')
        ->not->toHaveKey('remember_token');
});

test('kolom is_valid verifikasi selalu dibaca sebagai boolean', function () {
    expect((new Verification(['is_valid' => '1']))->is_valid)->toBeTrue()
        ->and((new Verification(['is_valid' => 0]))->is_valid)->toBeFalse()
        ->and((new Verification(['is_valid' => false]))->is_valid)->toBeFalse();
});

test('tanggal reviewed_at pengajuan pakar otomatis di-cast menjadi objek tanggal', function () {
    $application = new ExpertApplication(['reviewed_at' => '2026-12-17 10:00:00']);

    expect($application->reviewed_at)->toBeInstanceOf(DateTimeInterface::class)
        ->and($application->reviewed_at->format('Y-m-d'))->toBe('2026-12-17');
});
