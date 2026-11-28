<?php

namespace App\Policies;

use App\Models\ExpectedCall;
use App\Models\User;

/**
 * Each user sees and changes only their own expected calls.
 */
class ExpectedCallPolicy
{
    public function view(User $user, ExpectedCall $expectedCall): bool
    {
        return $user->id === $expectedCall->user_id;
    }

    public function update(User $user, ExpectedCall $expectedCall): bool
    {
        return $user->id === $expectedCall->user_id;
    }

    public function delete(User $user, ExpectedCall $expectedCall): bool
    {
        return $user->id === $expectedCall->user_id;
    }
}
