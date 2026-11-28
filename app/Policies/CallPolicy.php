<?php

namespace App\Policies;

use App\Models\Call;
use App\Models\User;

/**
 * Each user sees and changes only their own calls.
 */
class CallPolicy
{
    public function view(User $user, Call $call): bool
    {
        return $user->id === $call->user_id;
    }

    public function update(User $user, Call $call): bool
    {
        return $user->id === $call->user_id;
    }

    public function delete(User $user, Call $call): bool
    {
        return $user->id === $call->user_id;
    }
}
