<?php

namespace App\Policies;

use App\Domains\Bot\Models\Bot;
use App\Models\User;

class BotPolicy
{
    public function view(User $user, Bot $bot): bool
    {
        return $bot->user_id === null || $bot->user_id === $user->id;
    }

    public function update(User $user, Bot $bot): bool
    {
        return $bot->user_id === null || $bot->user_id === $user->id;
    }

    public function delete(User $user, Bot $bot): bool
    {
        return $bot->user_id === null || $bot->user_id === $user->id;
    }
}
