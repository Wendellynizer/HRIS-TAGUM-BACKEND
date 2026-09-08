<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\User\HrisUserResource;
use App\Models\HrisUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => HrisUserResource::make($request->user()),
        ]);
    }

    public function login(LoginRequest $request): JsonResponse
    {

        $credentials = $request->safe()->only(['username', 'password']);
        $remember = $request->boolean('remember');

        if (! Auth::guard('web')->attempt($credentials, $remember)) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        $user = Auth::guard('web')->user();

        // do not proceed if inactive
        if (! $user->isActive()) {
            Auth::guard('web')->logout();

            return response()->json([
                'message' => "Account is {$user->status->value}",
            ], 403);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $user->forceFill(['last_login_at' => now()])->save();


        // 1 device at a time. logsout other authenticated devices
        if (config('session.driver') === 'database') {
            $sessionQuery = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id);

            if ($request->hasSession()) {
                $sessionQuery->where('id', '!=', $request->session()->getId());
            }

            $sessionQuery->delete();
        }

        return response()->json([
            'user' => HrisUserResource::make($user),
        ]);
    }

    //! not used at the moment
    public function register(RegisterRequest $request): JsonResponse
    {
        $validatedData = $request->validated();
        $validatedData['password'] = bcrypt($validatedData['password']);
        $user = HrisUser::create($validatedData);

        return response()->json([
            'message' => 'User created successfully',
            'user' => HrisUserResource::make($user),
        ], Response::HTTP_CREATED);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
