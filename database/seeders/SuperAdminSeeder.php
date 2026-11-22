<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the first Super Admin from the login details in the .env file:
 *
 *   SEED_ADMIN_NAME, SEED_ADMIN_EMAIL, SEED_ADMIN_PASSWORD
 *
 * The details are read from .env and never written in this file, because the code is in a public
 * repository. Run it by itself with:  php artisan db:seed --class=SuperAdminSeeder
 * It also runs as part of the normal `php artisan db:seed` when the details are set.
 *
 * Safe to run again: an account that already exists keeps its password and is only made sure to be
 * an active Super Admin. Set SEED_ADMIN_RESET_PASSWORD=true to put the .env password back on purpose.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) config('seed.admin.email')));
        $password = (string) config('seed.admin.password');

        if ($email === '' || $password === '') {
            $this->command?->warn('Super Admin not seeded: set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD in .env first.');

            return;
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->command?->error('Super Admin not seeded: the email is not valid or the password is shorter than 8 characters.');

            return;
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->forceFill(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true, 'permissions' => null]
                + (config('seed.admin.reset_password') ? ['password' => $password] : []))->save();
            $this->command?->info("Super Admin {$email} already exists; ".(config('seed.admin.reset_password') ? 'password reset from .env.' : 'password left as it is.'));

            return;
        }

        $user = User::create([
            'name' => trim((string) config('seed.admin.name')) ?: 'Super Admin', 'email' => $email, 'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN, 'is_active' => true, 'permissions' => null,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->command?->info("Super Admin {$email} created.");
    }
}
