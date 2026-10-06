<?php

namespace App\Http\Controllers\Superadmin;

use App\Constants\Constants;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\User\HrisUserResource;
use App\Models\HrisUser;
use App\Services\HrisUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
// use Illuminate\Support\Facades\DB;

class UserManagementController extends Controller
{
    public function __construct(
        protected HrisUserService $hrisUserService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->input('perPage', Constants::RECORDS_PER_PAGE), 100));

        $sortBy = $request->input('sortBy', 'lastname');
        $sortColumn = match (strtolower((string) $sortBy)) {
            'firstname' => 'firstname',
            'username' => 'username',
            'role' => 'role',
            'status' => 'status',
            'user_position', 'position' => 'user_position',
            'last_login_at', 'last_login' => 'last_login_at',
            'id' => 'id',
            default => 'lastname',
        };

        $sortDirection = strtolower((string) $request->input('sortDirection', 'asc'));
        $sortDirection = in_array($sortDirection, ['asc', 'desc'], true) ? $sortDirection : 'asc';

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
            ->filter($request->only(['search', 'username', 'firstname', 'lastname', 'role', 'status']))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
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
        abort_if($user->isSuperAdmin(), 404);

        abort_if($user->status === UserStatus::Suspended, 422, 'Cannot toggle a suspended user.');

        $newStatus = $user->isActive() ? UserStatus::Inactive : UserStatus::Active;
        $user->update(['status' => $newStatus]);

        if ($newStatus === UserStatus::Inactive) {
            $user->tokens()->delete();
            // DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return response()->json([
            'message' => 'Status updated successfully.',
            'status' => $user->status->value,
        ]);
    }
}
