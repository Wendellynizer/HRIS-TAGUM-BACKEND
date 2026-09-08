<?php

namespace App\Enums;

enum ApprovalStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'ACCEPTED';
    case Reject = 'REJECTED';
}
