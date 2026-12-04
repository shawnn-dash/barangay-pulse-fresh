<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a BARANGAY admin. The Super Admin can also do this from the web area
 * (Super Admin > Barangay Admins); this command is the console alternative.
 */
class CreateAdminUser extends Command
{
    protected $signature = 'admin:create
        {email : Email address of the Barangay Admin}
        {--barangay= : Code of the (active) barangay the admin manages, e.g. BRG00001}
        {--name= : Full name (asked interactively if omitted)}
        {--promote : Promote an EXISTING user to Barangay Admin without changing their password}
        {--require-change : Make the new admin choose their own password at first login (use when you set it for someone else)}';

    protected $description = 'Securely create a Barangay Admin (or promote an existing user). Passwords are prompted, never passed as arguments.';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $code = Str::upper(trim((string) $this->option('barangay')));
        $barangay = $code !== '' ? Barangay::where('code', $code)->first() : null;

        if (! $barangay || ! $barangay->isActive()) {
            $this->error('Provide --barangay=<code> of an ACTIVE barangay (create it first under Super Admin > Barangays).');

            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();

        if ($this->option('promote')) {
            if (! $existing) {
                $this->error("No user with email {$email} exists. Omit --promote to create a new Barangay Admin.");

                return self::FAILURE;
            }

            if ($existing->isSuperAdmin()) {
                $this->error('Super Admin accounts cannot be changed with this command.');

                return self::FAILURE;
            }

            $existing->role = User::ROLE_ADMIN;
            $existing->barangay_id = $barangay->id;
            $existing->is_approved = true;
            $existing->is_active = true;
            $existing->save();

            ActivityLog::record('admin.promoted', "Console: {$email} set as Barangay Admin of {$barangay->name}.", $existing, $barangay->id);
            $this->info("{$email} is now an approved Barangay Admin of {$barangay->name} (password unchanged).");

            return self::SUCCESS;
        }

        if ($existing) {
            $this->error("A user with email {$email} already exists. Use --promote to make them a Barangay Admin.");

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
        $user->role = User::ROLE_ADMIN;
        $user->barangay_id = $barangay->id;
        $user->is_approved = true;
        $user->is_active = true;
        $user->must_change_password = (bool) $this->option('require-change');
        $user->save();

        ActivityLog::record('admin.created', "Console: created Barangay Admin {$email} for {$barangay->name}.", $user, $barangay->id);
        $this->info("Barangay Admin {$email} created for {$barangay->name}. Sign in at /admin/login.");

        return self::SUCCESS;
    }
}
