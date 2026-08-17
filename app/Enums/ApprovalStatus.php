<?php

namespace App\Enums;

enum ApprovalStatus: string
{
    case Pending = 'PENDING';
    case Approve = 'ACCEPTED';
    case Reject = 'REJECTED';
}
