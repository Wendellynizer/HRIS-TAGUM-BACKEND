<?php

namespace App\Enums;

use App\Http\Resources\Appointment\CasualPlantCodeResource;
use App\Http\Resources\Appointment\ContractualPlantCodeResource;
use App\Http\Resources\Appointment\HonorariumPlantCodeResource;
use App\Models\PlantCodeItem\CasualPlantCode;
use App\Models\PlantCodeItem\ContractualPlantCode;
use App\Models\PlantCodeItem\HonorariumPlantCode;

enum PlantCodeType: string
{
    case Casual = 'CASUAL';
    case Contractual = 'CONTRACTUAL';
    case Honorarium = 'HONORARIUM';

    public function modelClass(): string
    {
        return match ($this) {
            self::Casual => CasualPlantCode::class,
            self::Contractual => ContractualPlantCode::class,
            self::Honorarium => HonorariumPlantCode::class,
        };
    }

    public function resourceClass(): string
    {
        return match ($this) {
            self::Casual => CasualPlantCodeResource::class,
            self::Contractual => ContractualPlantCodeResource::class,
            self::Honorarium => HonorariumPlantCodeResource::class,
        };
    }
}
