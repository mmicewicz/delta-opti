<?php

namespace App\Http\Controllers;

// use App\Models\TeamInvitation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        // The Teams feature is currently disabled, so pending team
        // invitations are not loaded (the modal showing them is disabled too,
        // see resources/js/pages/Dashboard.vue). To re-enable it, restore the
        // import above and this query, and pass it to the page:
        //
        // $email = strtolower($request->user()->email);
        //
        // $pendingInvitations = TeamInvitation::query()
        //     ->with(['inviter', 'team'])
        //     ->whereRaw('LOWER(email) = ?', [$email])
        //     ->whereNull('accepted_at')
        //     ->where(fn ($query) => $query
        //         ->whereNull('expires_at')
        //         ->orWhere('expires_at', '>=', now()))
        //     ->latest()
        //     ->get()
        //     ->map(fn (TeamInvitation $invitation) => [
        //         'code' => $invitation->code,
        //         'inviterName' => $invitation->inviter->name,
        //         'team' => [
        //             'name' => $invitation->team->name,
        //             'slug' => $invitation->team->slug,
        //         ],
        //     ]);

        return Inertia::render('Dashboard', [
            // 'pendingInvitations' => $pendingInvitations,
        ]);
    }
}
