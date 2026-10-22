<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActiveEmployee extends Model
{
    protected $table = 'vwActive';

    protected $primaryKey = 'ControlNo';

    protected $keyType = 'string';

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
}
