<?php

namespace App\Http\Resources\User;

use App\Enums\User\UserType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HrisUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $role = $this->role === UserType::Admin->value ? 'Administrator' : 'Super Admin';

        return [
            'id' => $this->id,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'username' => $this->username,
            'role' => $role,
            'status' => $this->status,
            'profile_pic' => $this->profile_pic,
            'user_position' => $this->user_position,
            'last_login_at' => $this->last_login_at,
        ];
    }
}
