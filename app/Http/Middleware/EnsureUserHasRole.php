<?php

namespace App\Http\Middleware;

use App\Enums\User\UserType;
use App\Models\HrisUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {

        $user = $request->user();

        abort_unless($user instanceof HrisUser, HttpResponse::HTTP_UNAUTHORIZED);

        abort_unless(
            $user->isActive(),
            HttpResponse::HTTP_FORBIDDEN,
            'Your account is inactive. Please contact the administrator.'
        );

        $allowedRoles = array_map(
            fn (string $role): UserType => UserType::from($role),
            $roles
        );

        abort_unless(
            $user->hasRole(...$allowedRoles),
            HttpResponse::HTTP_FORBIDDEN,
            'You do not have permission to access this resource.'
        );

        return $next($request);
    }
}
