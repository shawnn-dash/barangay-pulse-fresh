<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * The ONLY way to create a Super Admin. There is deliberately no web page for it.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'superadmin:create
        {email : Email address of the Super Admin}
        {--name= : Full name (asked interactively if omitted)}
        {--promote : Promote an EXISTING user (e.g. your current admin) to Super Admin without changing their password}';

    protected $description = 'Securely create the platform Super Admin (or promote an existing user). Passwords are prompted, never passed as arguments.';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($this->option('promote')) {
            if (! $existing) {
                $this->error("No user with email {$email} exists. Omit --promote to create a new Super Admin.");

                return self::FAILURE;
            }

            $existing->role = User::ROLE_SUPER_ADMIN;
            $existing->barangay_id = null; // platform level, not tied to one barangay
            $existing->is_approved = true;
            $existing->is_active = true;
            $existing->save();

            ActivityLog::record('superadmin.promoted', "Console: {$email} promoted to Super Admin.", $existing);
            $this->info("{$email} is now the Super Admin (password unchanged). Sign in at /admin/login.");

            return self::SUCCESS;
        }

        if ($existing) {
            $this->error("A user with email {$email} already exists. Use --promote to make them Super Admin.");

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Full name')));
        $password = (string) $this->secret('Password (min 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make(
            ['name' => $name, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = User::ROLE_SUPER_ADMIN;
        $user->is_approved = true;
        $user->is_active = true;
        $user->save();

        ActivityLog::record('superadmin.created', "Console: Super Admin {$email} created.", $user);
        $this->info("Super Admin {$email} created. Sign in at /admin/login.");

        return self::SUCCESS;
    }
}
