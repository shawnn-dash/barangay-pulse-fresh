<?php

namespace App\Policies;

use App\Models\FeedbackPost;
use App\Models\User;

class FeedbackPolicy
{
    /** The wall is shared inside one barangay; hidden posts only reach moderators and their author. */
    public function view(User $user, FeedbackPost $post): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ((int) $post->barangay_id !== (int) $user->barangay_id) {
            return false;
        }

        return ! $post->is_hidden || $user->isAdmin() || (int) $post->user_id === (int) $user->id;
    }

    public function manage(User $admin, FeedbackPost $post): bool
    {
        return $admin->isAdmin()
            && $admin->is_active
            && $admin->barangay_id !== null
            && (int) $post->barangay_id === (int) $admin->barangay_id;
    }

    public function author(User $user, FeedbackPost $post): bool
    {
        return (int) $post->user_id === (int) $user->id;
    }
}
