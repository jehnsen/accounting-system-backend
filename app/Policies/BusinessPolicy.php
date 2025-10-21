<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    /**
     * Determine if the user can view the business.
     */
    public function view(User $user, Business $business): bool
    {
        return $user->businesses->contains($business->id);
    }

    /**
     * Determine if the user can update the business.
     */
    public function update(User $user, Business $business): bool
    {
        return $business->owner_id === $user->id;
    }

    /**
     * Determine if the user can delete the business.
     */
    public function delete(User $user, Business $business): bool
    {
        return $business->owner_id === $user->id;
    }
}
