<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UpdateUserPasswordRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\User\HrisUserResource;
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
        return response()->json([
            'user' => HrisUserResource::make($request->user()),
        ]);
    }

    public function update(UpdateUserRequest $request): JsonResponse
    {
        $user = $this->hrisUserService->update($request->user(), $request->validated());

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

        return response()->json([
            'message' => 'User password updated successfully',
        ]);
    }
}
