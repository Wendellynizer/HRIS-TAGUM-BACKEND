<?php

namespace App\Enums;

enum DailyTimeRecordType: string
{
    case Present = 'PRESENT';
    case Absent = 'ABSENT';
    case OnLeave = 'ON_LEAVE';
    case OnLeaveAm = 'ON_LEAVE_AM';
    case OnLeavePm = 'ON_LEAVE_PM';
    case HalfDay = 'HALF_DAY';
    case Holiday = 'HOLIDAY';
    case RestDay = 'REST_DAY';
    case OfficialBusiness = 'OFFICIAL_BUSINESS';
    case PassSlip = 'PASS_SLIP';
    case Pending = 'PENDING';

    public static function getLeaveStatuses(): array
    {
        return [
            self::OnLeave->value,
            self::OnLeaveAm->value,
            self::OnLeavePm->value,
            self::HalfDay->value,
        ];
    }

    public static function getPresentStatuses(): array
    {
        return [
            self::Present->value,
            self::OfficialBusiness->value,
            self::PassSlip->value,
        ];
    }
}
