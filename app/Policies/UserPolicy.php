<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * A Barangay Admin may manage a resident / youth account only when it belongs to the
     * admin's OWN barangay. This is the barangay data-isolation rule for resident records.
     */
    public function manageResident(User $admin, User $resident): bool
    {
        return $admin->isAdmin()
            && $admin->is_active
            && $admin->barangay_id !== null
            && $resident->isResidentArea()
            && (int) $resident->barangay_id === (int) $admin->barangay_id;
    }
}
