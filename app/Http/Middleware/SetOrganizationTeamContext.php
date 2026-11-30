<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetOrganizationTeamContext
{
    public function handle(Request $request, Closure $next, string $parameter = 'organization'): Response
    {
        setPermissionsTeamId(null);

        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $routeOrganization = $request->route($parameter);
        $organization = $routeOrganization instanceof Organization
            ? $routeOrganization
            : Organization::query()->findOrFail($routeOrganization);

        abort_unless($user->isSuperAdmin() || (
            $organization->status === 'active'
            && $user->organizations()
                ->whereKey($organization->getKey())
                ->wherePivot('status', 'active')
                ->exists()
        ), 403);

        setPermissionsTeamId($organization);

        try {
            return $next($request);
        } finally {
            setPermissionsTeamId(null);
        }
    }
}
