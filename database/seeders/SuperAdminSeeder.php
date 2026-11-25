<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Optional one-time bootstrap of the Super Admin from environment variables.
 * `php artisan superadmin:create <email>` is preferred (it prompts for the password so
 * nothing is stored in .env). Never overwrites an existing account.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = Str::lower(trim((string) env('INITIAL_SUPERADMIN_EMAIL')));
        $password = (string) env('INITIAL_SUPERADMIN_PASSWORD');

        if ($email === '' || strlen($password) < 12) {
            $this->command?->warn('Set INITIAL_SUPERADMIN_EMAIL and INITIAL_SUPERADMIN_PASSWORD (12+ characters) in .env, or use: php artisan superadmin:create <email>');

            return;
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->warn("User {$email} already exists; nothing changed. Use: php artisan superadmin:create {$email} --promote");

            return;
        }

        $user = new User([
            'name' => env('INITIAL_SUPERADMIN_NAME', 'Platform Super Admin'),
            'email' => $email,
            'password' => $password,
        ]);
        $user->role = User::ROLE_SUPER_ADMIN;
        $user->is_approved = true;
        $user->is_active = true;
        $user->save();

        $this->command?->info("Super Admin {$email} created. Remove INITIAL_SUPERADMIN_PASSWORD from .env now.");
    }
}
