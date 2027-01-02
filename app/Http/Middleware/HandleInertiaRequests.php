<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
    #[\Override]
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
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            // The sidebar's business switcher needs this on every page, not
            // just organization-scoped ones, so a signed-in user can jump into
            // a business from anywhere (the dashboard, settings, and so on).
            'organizations' => fn () => $request->user()
                ?->organizations()
                ->orderBy('name')
                ->get(['organizations.id', 'organizations.name', 'organizations.slug']) ?? [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'can' => fn (): array => $this->organizationPermissions($request),
        ];
    }

    /**
     * What the user may do in the business named in the URL, keyed by
     * permission. Every key is always present (false away from a business),
     * so pages can read any permission without checking for it first.
     *
     * @return array<string, bool>
     */
    private function organizationPermissions(Request $request): array
    {
        $organization = $request->route('organization');

        return collect(Permission::cases())
            ->mapWithKeys(fn (Permission $permission): array => [
                $permission->value => $organization instanceof Organization && Gate::allows($permission->value, $organization),
            ])
            ->all();
    }
}
