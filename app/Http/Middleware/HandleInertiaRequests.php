<?php

namespace App\Http\Middleware;

use App\Queries\Currencies\FindDefaultCurrency;
use App\Queries\Orders\CountOrdersAwaitingFulfilment;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // The Teams feature is currently disabled, so these props are
            // shared empty and cost no queries. To re-enable it, restore:
            // 'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            // 'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
            'currentTeam' => null,
            'teams' => [],
            'defaultCurrency' => fn () => app(FindDefaultCurrency::class)->handle(),
            'ordersAwaitingFulfilment' => fn () => $user ? app(CountOrdersAwaitingFulfilment::class)->handle() : 0,
        ];
    }
}
