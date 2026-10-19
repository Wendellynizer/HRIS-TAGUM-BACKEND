<?php

namespace App\Enums;

enum PermissionCategory: string
{
    case Admin = 'transadmin';
    case AdminCasual = 'transadmincasual';
    case AdminContractual = 'transadmincontractual';
    case AdminHonorarium = 'transadminhonorarium';
    case AdminRegular = 'transadminregular';

    case Library = 'library';
    case PayrollRegular = 'transpayrollregular';
    case Report = 'report';
    case Settings = 'settings';
    case Dashboard = 'dashboard';

    public function group(): string
    {
        return match ($this) {
            self::Admin,
            self::AdminCasual,
            self::AdminContractual,
            self::AdminHonorarium,
            self::AdminRegular => 'admin',
            self::PayrollRegular => 'payroll',
            self::Settings => 'settings',
            self::Report => 'reports',
            self::Library => 'libraries',
            self::Dashboard => 'dashboard',
        };
    }

    public function prefix(): string
    {
        return match ($this) {
            self::AdminCasual => 'Casual > ',
            self::AdminContractual => 'Contractual > ',
            self::AdminHonorarium => 'Honorarium > ',
            self::AdminRegular,
            self::PayrollRegular => 'Regular > ',
            default => '',
        };
    }
}
