<?php

namespace Database\Seeders;

use App\Enums\PlatformRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            GeographySeeder::class,
            KinshasaQuartiersSeeder::class,
            JobCategorySeeder::class,
            CourseCategorySeeder::class,
            ServiceCategorySeeder::class,
        ]);

        // Comptes de développement uniquement.
        if (app()->environment('local')) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@edl.local'],
                ['first_name' => 'Admin', 'last_name' => 'EDL', 'password' => 'password'],
            );
            $admin->forceFill(['email_verified_at' => now()])->save();
            $admin->syncRoles([PlatformRole::Admin->value]);

            $candidate = User::firstOrCreate(
                ['email' => 'candidat@edl.local'],
                ['first_name' => 'Grâce', 'last_name' => 'Mbuyi', 'phone' => '0812345678', 'password' => 'password'],
            );
            $candidate->forceFill(['email_verified_at' => now()])->save();
            $candidate->syncRoles([PlatformRole::Candidate->value]);
        }
    }
}
