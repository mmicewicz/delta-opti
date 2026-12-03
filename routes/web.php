<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

// The Teams multi-tenancy routing below is currently disabled in favour of
// the single /admin area (see routes/admin.php). Kept so it can be
// re-enabled later.
//
// use App\Http\Controllers\DashboardController;
// use App\Http\Controllers\Teams\TeamInvitationController;
// use App\Http\Middleware\EnsureTeamMembership;
//
// Route::prefix('{current_team}')
//     ->middleware(['auth', 'verified', EnsureTeamMembership::class])
//     ->group(function () {
//         Route::get('dashboard', DashboardController::class)->name('dashboard');
//     });
//
// Route::middleware(['auth'])->group(function () {
//     Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
//     Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
// });

// Passkeys are currently disabled (see config/fortify.php). Restore this
// route together with the feature to let browsers find where passkeys are
// managed.
//
// Route::get('.well-known/passkey-endpoints', function () {
//     return response()->json([
//         'enroll' => route('security.edit'),
//         'manage' => route('security.edit'),
//     ]);
// })->name('well-known.passkeys');

require __DIR__.'/admin.php';
