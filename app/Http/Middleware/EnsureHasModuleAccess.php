<?php

namespace App\Http\Middleware;

use App\Enums\Module\ModuleAction;
use App\Models\HrisUser;
use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasModuleAccess
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $mkey, string $action = 'view'): Response
    {
        // ! temporary disabled permission check
        // $user = $request->user();

        // abort_unless($user instanceof HrisUser, HttpResponse::HTTP_UNAUTHORIZED);

        // abort_unless(
        //     $user->isActive(),
        //     HttpResponse::HTTP_FORBIDDEN,
        //     'Your account is inactive. Please contact the administrator.'
        // );

        // if ($user->isSuperAdmin()) {
        //     return $next($request);
        // }

        // $moduleAction = ModuleAction::tryFrom($action);

        // abort_if(
        //     $moduleAction === null,
        //     HttpResponse::HTTP_FORBIDDEN,
        //     "Invalid module action: {$action}"
        // );

        // abort_unless(
        //     $this->permissionService->can($user, $mkey, $moduleAction),
        //     HttpResponse::HTTP_FORBIDDEN,
        //     'You do not have permission to access this resource.'
        // );

        return $next($request);
    }
}
