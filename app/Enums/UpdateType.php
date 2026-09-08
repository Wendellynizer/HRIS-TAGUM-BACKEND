<?php

namespace App\Enums;

enum UpdateType: string
{
    case Edit = 'Edit';
    case Add = 'Add';
    case Delete = 'Delete';
}
