<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Forgot / reset password using Laravel's built-in token broker (hashed, single-use, expiring).
 * Responses never reveal whether an email has an account.
 */
class PasswordResetController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $request->validate(['email' => ['required', 'string', 'email']]);

        // Only active, approved accounts can receive a link. The outcome is ignored on purpose
        // so the page answers identically for unknown, deactivated and throttled accounts.
        Password::sendResetLink([
            'email' => $request->input('email'),
            'is_active' => true,
            'is_approved' => true,
        ]);

        return back()->with('status', 'If an account exists for that email address, we have sent a password reset link to it.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $loginPath = '/';

        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => $data['token'],
                'is_active' => true,
                'is_approved' => true,
            ],
            function (User $user, string $password) use (&$loginPath) {
                // Throwing here leaves the token unused, so the person can simply try again.
                if (! $user->isResidentArea() && strlen($password) < 12) {
                    throw ValidationException::withMessages([
                        'password' => 'Administrator passwords must be at least 12 characters.',
                    ]);
                }

                $user->forceFill([
                    'password' => $password, // hashed by the model's `hashed` cast
                    'remember_token' => Str::random(60),
                ]);
                $user->must_change_password = false;
                $user->save();

                event(new PasswordReset($user));

                if (! $user->isResidentArea()) {
                    ActivityLog::record('auth.password_reset', "{$user->name} reset their password.", $user, $user->barangay_id, $user->id);
                }

                $loginPath = $user->isResidentArea() ? '/' : '/admin/login';
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // One message for a bad token, unknown email or expired link.
            throw ValidationException::withMessages([
                'email' => 'This password reset link is invalid or has expired. Please request a new one.',
            ]);
        }

        return redirect($loginPath)->with('status', 'Your password has been reset. You can now log in.');
    }
}
