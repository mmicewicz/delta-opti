<?php

namespace App\Http\Responses\Concerns;

use App\Models\Team;
use Illuminate\Http\Request;

trait RedirectsToCurrentTeam
{
    /**
     * Get the path to redirect to. Redirects are not scoped to a team, as
     * the panel is a single /admin area.
     */
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        return $redirect;
    }

    protected function currentTeam(Request $request): Team
    {
        $user = $request->user();

        abort_if(! $user, 403);

        $team = $user->currentTeam ?? $user->personalTeam();

        abort_if(! $team, 403);

        return $team;
    }
}
