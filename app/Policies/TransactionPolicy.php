<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Registered for every transaction model (service request, blotter, health appointment,
 * community report). Two questions only: is this MY record, or do I manage this barangay?
 */
class TransactionPolicy
{
    /** A resident can open only records they submitted themselves. */
    public function viewOwn(User $user, Model $transaction): bool
    {
        return $user->isResidentArea() && (int) $transaction->user_id === (int) $user->id;
    }

    /** A Barangay Admin can process only records of their own barangay. */
    public function manage(User $admin, Model $transaction): bool
    {
        return $admin->isAdmin()
            && $admin->is_active
            && $admin->barangay_id !== null
            && (int) $transaction->barangay_id === (int) $admin->barangay_id;
    }
}
