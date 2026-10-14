<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UpdateUserPasswordRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\HrisUserAccessResource;
use App\Http\Resources\User\HrisUserResource;
use App\Services\ActivityLoggerService;
use App\Services\HrisUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HrisUserController extends Controller
{
    public function __construct(
        protected HrisUserService $hrisUserService,
    ) {}

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('permissions.module');

        return response()->json([
            'user' => HrisUserResource::make($user),
        ]);
    }

    public function permissions(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load('permissions.module');

        return response()->json(
            HrisUserAccessResource::collection($user->permissions)
        );
    }

    public function update(UpdateUserRequest $request): JsonResponse
    {
        $user = $this->hrisUserService->update($request->user(), $request->validated());

        ActivityLoggerService::logAction(
            'User',
            "{$user->getFullName()} updated their profile.",
            $user,
            event: 'updated'
        );

        return response()->json([
            'message' => 'User profile updated successfully',
            'user' => HrisUserResource::make($user),
        ]);
    }

    public function changePassword(UpdateUserPasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update([
            'password' => $request->validated('new_password'),
        ]);

        ActivityLoggerService::logAction(
            'User',
            "{$user->getFullName()} changed their password.",
            $user,
            event: 'password_changed'
        );

        return response()->json([
            'message' => 'User password updated successfully',
        ]);
    }
}
