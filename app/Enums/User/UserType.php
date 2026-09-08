<?php

namespace App\Enums\User;

enum UserType: string
{
    case Admin = 'admin';
    case SuperAdmin = 'superadmin';
}
