<?php

namespace App\Models;

use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use Database\Factories\HrisUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// use Illuminate\Database\Eloquent\Model;

class HrisUser extends Authenticatable
{
    /** @use HasFactory<HrisUserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'tblHrisUser';

    protected $fillable = [
        'firstname',
        'lastname',
        'username',
        'password',
        'role',
        'status',
        'profile_pic',
        'user_position',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserType::class,
            'status' => UserStatus::class,
        ];
    }

    public function hasRole(UserType ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function getFullName(): string
    {
        return trim("{$this->firstname} {$this->lastname}");
    }
}
