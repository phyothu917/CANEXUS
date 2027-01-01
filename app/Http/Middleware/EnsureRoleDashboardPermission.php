<?php

namespace App\Http\Middleware;

use App\Support\AdminDashboardAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleDashboardPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 403);

        $role = $request->attributes->get('activeRole');
        $permission = AdminDashboardAccess::dashboardPermissionForRole($role);

        abort_unless($user->can($permission), 403);

        return $next($request);
    }
}
