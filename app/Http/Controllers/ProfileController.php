<?php

namespace App\Http\Controllers;

use App\Support\Notifier;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rules\Password;

/**
 * "My profile" for every role. It only ever touches the signed-in user (never an ID from the
 * request), so nobody can edit another person's account through these routes.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return $this->page($request->user(), 'profile');
    }

    public function edit(Request $request): View
    {
        return $this->page($request->user(), 'edit-profile');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $data = Arr::only($request->validated(), ['name', 'email', 'phone', 'address', 'purok', 'birthdate']);

        // Compare the real values (not isDirty(), which depends on how the model was loaded).
        $identityChanged = $user->isResidentArea() && (
            (array_key_exists('name', $data) && $user->name !== $data['name'])
            || (array_key_exists('birthdate', $data)
                && $user->birthdate?->format('Y-m-d') !== ($data['birthdate'] ? Carbon::parse($data['birthdate'])->format('Y-m-d') : null))
        );

        $user->fill($data);
        $message = 'Profile updated successfully.';

        if ($user->isResidentArea()) {

            if ($user->verification_status === User::VERIFICATION_VERIFIED && $identityChanged) {
                // Identity details changed after verification: the barangay must check them again.
                $user->verification_status = User::VERIFICATION_PENDING;
                $user->verified_at = null;
                $user->verified_by = null;
                $message = 'Profile updated. Because your name or birth date changed, your barangay needs to verify your details again.';
            } elseif ($user->verification_status === User::VERIFICATION_NEEDS_CORRECTION) {
                $user->verification_status = User::VERIFICATION_PENDING;
                $user->verification_note = null;
                $message = 'Profile updated and sent back to your barangay for verification.';
            }
        }

        $backToPending = $user->isResidentArea() && $user->isDirty('verification_status')
            && $user->verification_status === User::VERIFICATION_PENDING;

        $user->save();

        if ($backToPending) {
            Notifier::send(Notifier::adminsOf((int) $user->barangay_id), 'residents', $user->name.' updated their details', 'Waiting for verification again.', route('admin.residents.show', $user->id, false), (int) $user->barangay_id);
        }

        return redirect($user->areaPrefix().'/profile')->with('status', $message);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required', 'confirmed', 'different:current_password',
                Password::min($user->isResidentArea() ? 8 : 12)->letters()->numbers(),
            ],
        ], [
            'current_password.current_password' => 'That password is not correct.',
            'password.different' => 'Your new password must be different from the current one.',
        ]);

        $wasForced = $user->must_change_password;

        $user->password = $data['password']; // hashed by the model's `hashed` cast
        $user->must_change_password = false;
        $user->save();

        $request->session()->regenerate();

        if (! $user->isResidentArea()) {
            ActivityLog::record('auth.password_changed', "{$user->name} changed their password.", $user, $user->barangay_id);
        }

        return redirect($wasForced ? $user->dashboardPath() : $user->areaPrefix().'/profile')
            ->with('status', 'Your password has been changed.');
    }

    private function page(User $user, string $page): View
    {
        $user->loadMissing('barangay');

        if ($user->isSuperAdmin()) {
            $view = 'superadmin.profile';
        } elseif ($user->isAdmin()) {
            $view = 'admin.'.$page;
        } else {
            $view = 'resident.'.$page;
        }

        return view($view, compact('user'));
    }
}
