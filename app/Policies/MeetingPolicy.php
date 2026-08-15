<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;

class MeetingPolicy
{
    public function create(User $user): bool
    {
        return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_ORGANISATEUR], true);
    }

    public function publish(User $user, Meeting $meeting): bool
    {
        return $user->role === User::ROLE_ADMIN || (int) $meeting->organizer_id === (int) $user->id;
    }
}


