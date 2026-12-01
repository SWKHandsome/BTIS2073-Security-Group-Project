<?php

namespace App\Policies;

use App\Models\User;

class ProfilePolicy
{
    /**
     * Determine whether the user may view or reveal the target profile's PII.
     */
    public function view(User $user, User $profile): bool
    {
        return (int) $user->id === (int) $profile->id;
    }
}
