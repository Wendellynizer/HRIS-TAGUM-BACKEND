<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\HrisUserResource;
use App\Models\HrisUser;
use App\Services\ActivityLoggerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->safe()->only(['username', 'password']);
        $remember = $request->boolean('remember');

        if (! Auth::guard('web')->attempt($credentials, $remember)) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        /** @var HrisUser $user */
        $user = Auth::guard('web')->user();

        // do not proceed if inactive
        if (! $user->isActive()) {
            ActivityLoggerService::logAuthEvent(
                'inactive_login_attempted',
                "{$user->getFullName()} attempted to login but account is {$user->status->value}.",
                $user
            );

            Auth::guard('web')->logout();

            return response()->json([
                'message' => "Account is {$user->status->value}",
            ], 403);
        }

        ActivityLoggerService::logAuthEvent(
            'login',
            "'{$user->getFullName()}' logged in successfully.",
            $user
        );

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()])->save();

        // 1 device at a time. logsout other authenticated devices
        if (config('session.driver') === 'database') {
            $sessionQuery = DB::table(config('session.table', 'hris_sessions'))
                ->where('user_id', $user->id);

            if ($request->hasSession()) {
                $sessionQuery->where('id', '!=', $request->session()->getId());
            }

            $sessionQuery->delete();
        }

        $user->load('permissions.module');

        return response()->json([
            'user' => HrisUserResource::make($user),
        ]);
    }

    public function logout(Request $request): Response
    {
        /** @var HrisUser|null $user */
        $user = Auth::guard('web')->user();

        if ($user) {
            ActivityLoggerService::logAuthEvent(
                'logout',
                "{$user->getFullName()} logged out successfully.",
                $user
            );
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
