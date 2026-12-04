<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profile photos. Upload and removal only ever touch the signed-in user. The photo is kept on the
 * private disk (re-encoded, metadata stripped) and is served only to the owner, the owner's own
 * barangay admins, and the Super Admin; anyone else gets a 404.
 */
class AvatarController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=6000,max_height=6000'],
        ], [
            'photo.required' => 'Please choose a photo to upload.',
            'photo.image' => 'The photo must be a JPG, PNG or WebP image.',
            'photo.mimes' => 'The photo must be a JPG, PNG or WebP image.',
            'photo.max' => 'The photo may not be larger than 2 MB.',
            'photo.dimensions' => 'The photo must be at least 64 x 64 and no larger than 6000 x 6000 pixels.',
        ]);

        $user = $request->user();
        $new = ImageStore::storeAvatar($request->file('photo'), 'avatars', 320, 'photo');

        ImageStore::delete($user->avatar_path);
        $user->avatar_path = $new; // not mass-assignable on purpose
        $user->save();

        $this->audit($user, 'auth.avatar_changed', 'changed their profile photo.');

        return redirect($this->back($user))->with('status', 'Profile photo updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            ImageStore::delete($user->avatar_path);
            $user->avatar_path = null;
            $user->save();
            $this->audit($user, 'auth.avatar_removed', 'removed their profile photo.');
        }

        return redirect($this->back($user))->with('status', 'Profile photo removed.');
    }

    public function show(Request $request, int $user): Response
    {
        $viewer = $request->user();
        $owner = User::query()->findOrFail($user);

        $allowed = $viewer->id === $owner->id
            || $viewer->isSuperAdmin()
            || ($viewer->isAdmin() && $viewer->barangay_id !== null && $viewer->barangay_id === $owner->barangay_id);

        // 404 (not 403) so nobody can probe which accounts have a photo.
        abort_unless($allowed && $owner->avatar_path && Storage::disk('local')->exists($owner->avatar_path), 404);

        return Storage::disk('local')->response($owner->avatar_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** The Super Admin has a single profile page; everyone else edits on /profile/edit. */
    private function back(User $user): string
    {
        return $user->isSuperAdmin() ? '/superadmin/profile' : $user->areaPrefix().'/profile/edit';
    }

    private function audit(User $user, string $action, string $what): void
    {
        // Admin actions are audited; residents' own profile edits are not logged (same as other profile edits).
        if (! $user->isResidentArea()) {
            ActivityLog::record($action, "{$user->name} {$what}", $user, $user->barangay_id);
        }
    }
}
