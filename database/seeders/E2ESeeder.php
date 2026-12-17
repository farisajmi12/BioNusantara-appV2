<?php

namespace Database\Seeders;

use App\Models\Observation;
use App\Models\Role;
use App\Models\Species;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data awal untuk pengujian browser (Playwright).
 *
 * Dipakai oleh: php artisan db:seed --env=e2e --class=E2ESeeder
 * Akun yang disediakan semuanya memakai password: password123
 */
class E2ESeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('E2ESeeder tidak dijalankan di lingkungan production.');

            return;
        }

        $roles = [
            ['id' => 1, 'name' => 'admin', 'display_name' => 'Administrator'],
            ['id' => 2, 'name' => 'expert', 'display_name' => 'Pakar Biodiversitas'],
            ['id' => 3, 'name' => 'user', 'display_name' => 'Citizen Scientist'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['id' => $role['id']], $role);
        }

        $accounts = [
            ['name' => 'Admin BioNusantara', 'email' => 'admin@bionusantara.test', 'role_id' => 1],
            ['name' => 'Dr. Pakar BioNusantara', 'email' => 'pakar@bionusantara.test', 'role_id' => 2],
            ['name' => 'Warga Pengamat', 'email' => 'warga@bionusantara.test', 'role_id' => 3],
        ];

        $users = [];

        foreach ($accounts as $account) {
            $users[$account['role_id']] = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password123'),
                    'role_id' => $account['role_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }

        $species = [
            ['scientific_name' => 'Bubalus depressicornis', 'common_name' => 'Anoa Dataran Rendah', 'category' => 'mamalia'],
            ['scientific_name' => 'Rhyticeros undulatus', 'common_name' => 'Rangkong Badak', 'category' => 'burung'],
            ['scientific_name' => 'Varanus komodoensis', 'common_name' => 'Komodo', 'category' => 'reptil'],
        ];

        foreach ($species as $row) {
            Species::updateOrCreate(
                ['scientific_name' => $row['scientific_name']],
                $row + ['description' => 'Data contoh untuk pengujian otomatis.'],
            );
        }

        Observation::updateOrCreate(
            ['user_id' => $users[3]->id, 'notes' => 'Observasi contoh untuk pengujian otomatis.'],
            [
                'category' => 'mamalia',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'status' => 'pending',
                'species_name_ai' => 'Bubalus depressicornis',
                'observation_date' => now()->toDateString(),
            ],
        );
    }
}
