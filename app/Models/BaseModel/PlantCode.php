<?php

namespace App\Models\BaseModel;

use App\Models\DepartmentHead;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

abstract class PlantCode extends Model
{
    protected $primaryKey = 'PMID';
    public $incrementing = false;
    public $timestamps = false;

    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'PlantCode', 'PlantCode')
            ->leftJoin('xPersonal', 'xPersonal.ControlNo', '=', 'xService.ControlNo')
            ->select([
                'xService.*',
                'xPersonal.Surname',
                'xPersonal.Firstname',
                'xPersonal.Middlename',
            ]);
    }

    public function departmentHead(): HasOne
    {
        return $this->hasOne(DepartmentHead::class, 'office', 'Office');
    }

    public function scopeFilterPlacement(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['plant_code'] ?? null, function ($q, $value) {
                $val = trim(urldecode((string) $value));
                $q->where('PlantCode', $val);
            })
            ->when($filters['office'] ?? null, function ($q, $value) {
                $val = trim(urldecode((string) $value));
                $q->where(fn($sub) => $sub->where('OffCode', $val)->orWhere('Office', $val));
            })
            ->when($filters['division'] ?? null, function ($q, $value) {
                $val = trim(urldecode((string) $value));
                $q->where(fn($sub) => $sub->where('DivCode', $val)->orWhere('Divisions', $val));
            })
            ->when($filters['section'] ?? null, function ($q, $value) {
                $val = trim(urldecode((string) $value));
                $q->where(fn($sub) => $sub->where('SecCode', $val)->orWhere('Sections', $val));
            })
            ->when($filters['charge'] ?? null, function ($q, $value) {
                $q->whereRelation('services', fn($s) => $s->forCharge($value));
            });
    }
}
