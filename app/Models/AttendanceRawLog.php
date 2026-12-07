<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;

class AttendanceRawLog extends Model
{
    protected $table = 'BIO_DB.dbo.tblAttendanceLogs';

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('voided_at');
    }
}
