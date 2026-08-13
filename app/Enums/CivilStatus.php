<?php

namespace App\Enums;

enum CivilStatus: string
{
    case Single = 'SINGLE';
    case Married = 'MARRIED';
    case Widowed = 'WIDOWED';
    case Separated = 'SEPARATED';
    case Others = 'OTHER/S';
}
