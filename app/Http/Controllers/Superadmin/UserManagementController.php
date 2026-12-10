<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\User\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\User\HrisUserResource;
use App\Models\HrisUser;
use App\Services\HrisUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class UserManagementController extends Controller
{
    public function __construct(
        protected HrisUserService $hrisUserService,
    ) {}

    public function index(PaginationRequest $request): JsonResponse
    {
        $users = HrisUser::query()
            ->select([
                'id',
                'firstname',
                'lastname',
                'username',
                'role',
                'status',
                'profile_pic',
                'user_position',
                'last_login_at',
            ])
            ->where('role', '!=', UserType::SuperAdmin->value)
            ->applySearch(
                ['username', 'firstname', 'lastname', 'role', 'status'],
                $request->validated('search')
            )
            ->applySort(
                allowedColumns: ['username', 'firstname', 'lastname', 'role', 'status'],
                defaultSort: [
                    'lastname' => 'asc',
                    'firstname' => 'asc',
                ],
                sortColumnString: $request->validated('sort'),
            )
            ->smartPaginate()
            ->through(fn(HrisUser $item) => HrisUserResource::make($item));

        return response()->json($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $userInfo = $request->validated();
        $userInfo['role'] = UserType::Admin->value;

        $user = $this->hrisUserService->create($userInfo);

        return response()->json([
            'message' => 'User created successfully',
            'user' => HrisUserResource::make($user),
        ], Response::HTTP_CREATED);
    }

    public function show(HrisUser $user): JsonResponse
    {
        abort_if($user->isSuperAdmin(), 404);

        $user->load('permissions.module');

        return response()->json(HrisUserResource::make($user));
    }

    public function update(UpdateUserRequest $request, HrisUser $user): JsonResponse
    {
        abort_if($user->isSuperAdmin(), 404);

        $user = $this->hrisUserService->update($user, $request->validated());

        return response()->json([
            'message' => 'User updated successfully',
            'user' => HrisUserResource::make($user),
        ]);
    }

    public function resetPassword(HrisUser $user): JsonResponse
    {
        $this->hrisUserService->resetPassword($user);

        return response()->json([
            'message' => 'Password has been reset.',
        ]);
    }

    public function toggleAccountStatus(HrisUser $user): JsonResponse
    {
        $user = $this->hrisUserService->toggleAccountStatus($user);

        return response()->json([
            'message' => 'Status updated successfully.',
            'status' => $user->status->value,
        ]);
    }
}
