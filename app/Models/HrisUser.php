<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
// use Illuminate\Database\Eloquent\Model;

class HrisUser extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\HrisUserFactory> */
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
