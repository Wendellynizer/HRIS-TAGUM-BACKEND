<?php

namespace App\Models;

use Database\Factories\HrisUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

// use Illuminate\Database\Eloquent\Model;

class HrisUser extends Authenticatable
{
    /** @use HasFactory<HrisUserFactory> */
    use HasApiTokens, HasFactory;

    protected $table = 'tblHrisUser';

    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'password',
        'designation',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
