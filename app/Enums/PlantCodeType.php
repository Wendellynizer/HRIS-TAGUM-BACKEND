<?php

namespace App\Enums;

use App\Http\Resources\Appointment\CasualPlantCodeResource;
use App\Http\Resources\Appointment\ContractualPlantCodeResource;
use App\Http\Resources\Appointment\HonorariumPlantCodeResource;
use App\Models\PlantCodeItem\CasualPlantCode;
use App\Models\PlantCodeItem\ContractualPlantCode;
use App\Models\PlantCodeItem\HonorariumPlantCode;
use InvalidArgumentException;

enum PlantCodeType: string
{
    case Casual = 'CASUAL';
    case Contractual = 'CONTRACTUAL';
    case Honorarium = 'HONORARIUM';

    public static function fromValue(string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom(strtoupper(trim($value)))
            ?? throw new InvalidArgumentException("Unsupported plant code type [{$value}].");
    }

    public function statusCode(): string
    {
        return match ($this) {
            self::Casual => '00002',
            self::Contractual => '00003',
            self::Honorarium => '00004',
        };
    }

    public function modelClass(): string
    {
        return match ($this) {
            self::Casual => CasualPlantCode::class,
            self::Contractual => ContractualPlantCode::class,
            self::Honorarium => HonorariumPlantCode::class,
        };
    }


    // returns resource class depending on the status
    public function resourceClass(): string
    {
        return match ($this) {
            self::Casual => CasualPlantCodeResource::class,
            self::Contractual => ContractualPlantCodeResource::class,
            self::Honorarium => HonorariumPlantCodeResource::class,
        };
    }
}
