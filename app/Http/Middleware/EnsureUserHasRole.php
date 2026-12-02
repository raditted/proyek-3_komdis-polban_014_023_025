<?php

namespace App\Http\Middleware;

use App\Enums\RoleUser;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $allowedRoles = array_filter(
            array_map(static fn (string $role): ?RoleUser => RoleUser::tryFrom($role), $roles),
        );

        if ($allowedRoles === [] || ! $user->hasRole(...$allowedRoles)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
