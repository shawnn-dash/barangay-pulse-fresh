<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Registered for announcements, activities and projects.
 *  - manage: a Barangay Admin of the record's own barangay.
 *  - view  : Super Admin (everything), an admin of the same barangay (including drafts),
 *            residents of the same barangay (published records addressed to them only).
 */
class ContentPolicy
{
    public function manage(User $admin, Model $record): bool
    {
        return $admin->isAdmin()
            && $admin->is_active
            && $admin->barangay_id !== null
            && (int) $record->barangay_id === (int) $admin->barangay_id;
    }

    public function view(User $user, Model $record): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $record->barangay_id !== (int) $user->barangay_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isResidentArea() && $record->status === 'published' && $record->isVisibleTo($user);
    }
}
