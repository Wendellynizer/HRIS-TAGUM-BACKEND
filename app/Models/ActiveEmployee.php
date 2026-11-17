<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ActiveEmployee extends Model
{
    protected $table = 'vwActive';

    protected $primaryKey = 'ControlNo';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'BirthDate' => 'date:Y-m-d',
            'FromDate' => 'date:Y-m-d',
            'ToDate' => 'date:Y-m-d',
        ];
    }

    public function getName1Attribute(): ?string
    {
        return $this->attributes['Name1'] ?? null;
    }

    public function getName2Attribute(): ?string
    {
        return $this->attributes['Name2'] ?? null;
    }

    public function getName3Attribute(): ?string
    {
        return $this->attributes['Name3'] ?? null;
    }

    public function getName4Attribute(): ?string
    {
        return $this->attributes['Name4'] ?? null;
    }

    public function latestService(): HasOne
    {
        return $this->hasOne(Service::class, 'ControlNo', 'ControlNo')->ofMany('FromDate', 'max');
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'ControlNo', 'ControlNo');
    }

    public function currentService(): HasOne
    {
        return $this->hasOne(Service::class, 'ControlNo', 'ControlNo')
            ->whereColumn('FromDate', '<>', 'ToDate')
            ->where('FromDate', '<=', now()->toDateString())
            ->where('ToDate', '>=', now()->toDateString());
    }
}
