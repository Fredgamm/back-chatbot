<?php

namespace App\Policies;

use App\Domains\Site\Models\Site;
use App\Models\User;

class SitePolicy
{
    public function view(User $user, Site $site): bool
    {
        $bot = $site->bot;
        return !$bot || $bot->user_id === null || $bot->user_id === $user->id;
    }

    public function update(User $user, Site $site): bool
    {
        return $this->view($user, $site);
    }

    public function delete(User $user, Site $site): bool
    {
        return $this->view($user, $site);
    }
}
