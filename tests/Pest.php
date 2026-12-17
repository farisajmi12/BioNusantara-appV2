<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->beforeEach(function () {
        // Roles tidak ikut ter-seed oleh RefreshDatabase, padahal kolom
        // users.role_id punya foreign key ke tabel roles.
        seedRoles();
    })
    ->in('Feature');

// Unit test ikut memakai container Laravel (facade, config, view), tetapi
// tidak menyentuh database sama sekali.
pest()->extend(Tests\TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Isi tabel roles dengan 3 role bawaan aplikasi (1 admin, 2 pakar, 3 user).
 * Dipakai di test yang membutuhkan otorisasi berbasis role.
 */
function seedRoles(): void
{
    $roles = [
        ['id' => 1, 'name' => 'admin', 'display_name' => 'Administrator'],
        ['id' => 2, 'name' => 'expert', 'display_name' => 'Pakar Biodiversitas'],
        ['id' => 3, 'name' => 'user', 'display_name' => 'Citizen Scientist'],
    ];

    foreach ($roles as $role) {
        Role::updateOrCreate(['id' => $role['id']], $role);
    }
}

function adminUser(array $attributes = []): User
{
    return User::factory()->admin()->create($attributes);
}

function expertUser(array $attributes = []): User
{
    return User::factory()->expert()->create($attributes);
}

function citizenUser(array $attributes = []): User
{
    return User::factory()->citizen()->create($attributes);
}

/**
 * Upload gambar asli (PNG 1x1) tanpa bergantung pada ekstensi GD,
 * yang belum tentu terpasang di mesin pengembang.
 */
function fakeImageUpload(string $originalName = 'foto.png', string $mimeType = 'image/png'): UploadedFile
{
    static $counter = 0;

    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bionusantara-test-'.getmypid().'-'.(++$counter).'.png';

    file_put_contents(
        $path,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==')
    );

    return new UploadedFile($path, $originalName, $mimeType, null, true);
}

/**
 * Payload minimal yang valid untuk POST /user/observasi.
 */
function observationPayload(array $overrides = []): array
{
    return array_merge([
        'category' => 'mamalia',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'notes' => 'Anoa terlihat di tepi hutan.',
        'status' => 'pending',
    ], $overrides);
}

/**
 * Payload minimal yang valid untuk POST /ajukan-pakar.
 */
function expertApplicationPayload(array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Dr. Rina Wijaya',
        'institution' => 'Universitas Nusantara',
        'bio' => 'Peneliti mamalia endemik Sulawesi dengan pengalaman sepuluh tahun.',
        'email' => 'rina.wijaya@univ-nusantara.ac.id',
        'password' => 'RahasiaKuat123!',
        'password_confirmation' => 'RahasiaKuat123!',
    ], $overrides);
}
